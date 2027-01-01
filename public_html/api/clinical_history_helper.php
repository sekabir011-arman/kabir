<?php

/**
 * Synchronize visit-structured clinical history into patient_medical_history.
 * One source_key per visit/section prevents duplicate replay and preserves old visits.
 */
function clinicalHistoryTableColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $stmt->execute([':table' => $table, ':column' => $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function syncClinicalHistoryRecord(
    PDO $db,
    int $patientId,
    int $visitId,
    int $userId,
    string $category,
    string $title,
    ?string $description,
    ?string $relationship = null
): void {
    $title = trim($title);
    if ($title === '' && $description === null) return;
    $sourceKey = 'visit:' . $visitId . ':history:' . $category . ':' . sha1(strtolower($title));

    $existing = $db->prepare(
        'SELECT id FROM patient_medical_history
         WHERE patient_id=:patient_id AND source_key=:source_key LIMIT 1'
    );
    $existing->execute([
        ':patient_id' => $patientId,
        ':source_key' => $sourceKey,
    ]);
    $id = (int) $existing->fetchColumn();

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE patient_medical_history
             SET title=:title, description=:description, relationship=:relationship,
                 encounter_id=:encounter_id, status=\'active\', updated_at=NOW()
             WHERE id=:id'
        );
        $params = [
            ':title' => $title ?: $category,
            ':description' => $description,
            ':relationship' => $relationship,
            ':encounter_id' => $visitId,
            ':id' => $id,
        ];
        if (clinicalHistoryTableColumnExists($db, 'patient_medical_history', 'visit_id')) {
            $updateVisit = $db->prepare(
                'UPDATE patient_medical_history SET visit_id=:visit_id WHERE id=:id'
            );
            $updateVisit->execute([':visit_id' => $visitId, ':id' => $id]);
        }
        $stmt->execute($params);
        return;
    }

    $columns = 'patient_id, category, title, description, source, verification_status, status,
                encounter_id, relationship, recorded_by_user_id, source_key';
    $placeholders = ':patient_id,:category,:title,:description,\'clinician\',\'reviewed\',\'active\',
                     :encounter_id,:relationship,:recorded_by,:source_key';
    if (clinicalHistoryTableColumnExists($db, 'patient_medical_history', 'visit_id')) {
        $columns .= ', visit_id';
        $placeholders .= ', :visit_id';
    }

    $stmt = $db->prepare(
        'INSERT INTO patient_medical_history (' . $columns . ')
         VALUES (' . $placeholders . ')'
    );
    $params = [
        ':patient_id' => $patientId,
        ':category' => $category,
        ':title' => $title ?: $category,
        ':description' => $description,
        ':encounter_id' => $visitId,
        ':relationship' => $relationship,
        ':recorded_by' => $userId,
        ':source_key' => $sourceKey,
    ];
    if (isset($columns) && str_contains($columns, 'visit_id')) {
        $params[':visit_id'] = $visitId;
    }
    $stmt->execute($params);
}

function syncClinicalHistoryContext(
    PDO $db,
    int $patientId,
    int $visitId,
    mixed $context,
    int $userId
): void {
    if (!is_array($context)) return;

    $chief = is_string($context['chiefComplaints'] ?? null)
        ? (string) $context['chiefComplaints']
        : (is_array($context['chiefComplaints'] ?? null)
            ? implode(', ', array_filter(array_map('strval', $context['chiefComplaints'])))
            : '');
    if ($chief !== '') syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'chief_complaint','Chief complaint',$chief);

    $hpi = trim((string) ($context['historyOfPresentIllness'] ?? ''));
    if ($hpi !== '') syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'hpi','History of present illness',$hpi);

    $pastAll = $context['pastMedicalHistoryAll'] ?? [];
    $pastPositive = $context['pastMedicalHistory'] ?? [];
    if (is_array($pastAll) && !empty($pastAll)) {
        foreach ($pastAll as $name => $value) {
            if ($value === '+' || in_array((string) $name, array_map('strval', (array) $pastPositive), true)) {
                syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'chronic_condition',(string)$name,(string)$name);
            }
        }
    } elseif (is_array($pastPositive)) {
        foreach ($pastPositive as $name) syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'chronic_condition',(string)$name,(string)$name);
    }

    $simpleSections = [
        'surgicalHistory' => 'surgical_history',
        'personalHistory' => 'social_history',
        'familyHistory' => 'family_history',
        'allergyHistory' => 'allergy',
        'immunizationHistory' => 'immunization_history',
        'obstetricHistory' => 'obstetric_history',
        'gynaecologicalHistory' => 'gynaecological_history',
    ];
    foreach ($simpleSections as $key => $category) {
        $values = $context[$key] ?? [];
        if (!is_array($values)) continue;
        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value !== '') {
                syncClinicalHistoryRecord(
                    $db,$patientId,$visitId,$userId,$category,
                    $category === 'family_history' ? 'Family history risk' : ucfirst(str_replace('_',' ', $category)),
                    $value,
                    $category === 'family_history' ? 'family' : null
                );
            }
        }
    }

    foreach ((array) ($context['drugHistory'] ?? []) as $drug) {
        if (!is_array($drug)) continue;
        $name = trim((string) ($drug['name'] ?? $drug['drug_name'] ?? ''));
        if ($name === '') continue;
        $description = trim(implode(' ', array_filter([
            $drug['dose'] ?? '',
            $drug['duration'] ?? '',
            $drug['daily_dose'] ?? '',
        ])));
        syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'medication_history',$name,$description ?: null);
    }

    $examParts = [];
    foreach (['generalExamFindings','respiratoryExam','neurologicalExam','gastrointestinalExam','musculoskeletalExam','cardiovascularExam'] as $key) {
        if (!empty($context[$key])) $examParts[] = $key . ': ' . json_encode($context[$key], JSON_UNESCAPED_UNICODE);
    }
    if ($examParts) syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'examination','Examination',implode("\n",$examParts));

    if (!empty($context['previousInvestigationRows'])) {
        syncClinicalHistoryRecord(
            $db,$patientId,$visitId,$userId,'investigation','Investigations',
            json_encode($context['previousInvestigationRows'], JSON_UNESCAPED_UNICODE)
        );
    }
    if (!empty($context['differentialDiagnosis']) || !empty($context['investigationAdvice']) || !empty($context['diagnosis']) || !empty($context['salientFeatures'])) {
        $parts = [];
        foreach (['salientFeatures','differentialDiagnosis','investigationAdvice','diagnosis'] as $key) {
            if (!empty($context[$key])) $parts[] = $key . ': ' . (string) $context[$key];
        }
        syncClinicalHistoryRecord($db,$patientId,$visitId,$userId,'clinical_note','Clinical notes',implode("\n",$parts));
    }
}
