<?php
/**
 * Create Visit API
 * 
 * POST /api/visits/create.php
 * Reads camelCase field names from frontend.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';
require_once __DIR__ . '/../clinical_history_helper.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patientId', 'visitType']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}
$patientId = (int) $input['patientId'];
requirePatientScope($user, $patientId, 'create_visit');

// Validate visit type
$allowedVisitTypes = ['outpatient', 'inpatient', 'emergency', 'follow-up', 'admitted'];
$visitType = $input['visitType'];
if (!in_array($visitType, $allowedVisitTypes)) {
    errorResponse('Invalid visit type. Allowed: ' . implode(', ', $allowedVisitTypes), 400);
}

try {
    $db = Database::getInstance();
    $idempotencyKey = trim((string) ($input['idempotencyKey'] ?? $input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $duplicateVisit = $db->prepare('
            SELECT v.* FROM visits v
            WHERE v.patient_id=:patient_id AND v.idempotency_key=:key
            LIMIT 1
        ');
        $duplicateVisit->execute([
            ':patient_id' => $patientId,
            ':key' => $idempotencyKey,
        ]);
        $existingVisit = $duplicateVisit->fetch();
        if ($existingVisit) {
            successResponse([
                'id' => (int) $existingVisit['id'],
                'patient_id' => (int) $existingVisit['patient_id'],
                'duplicate' => true,
            ], 'Existing emergency visit returned');
            exit;
        }
    }

    $responsibleProfile = null;
    $responsibleProfileId = (int) (
        $input['responsible_doctor_profile_id']
        ?? $input['responsibleDoctorProfileId']
        ?? 0
    );
    if ($responsibleProfileId > 0) {
        $responsibleProfile = requireDoctorAction($db, $user, [
            'doctor_profile_id' => $responsibleProfileId,
        ]);
    }
    
    $stmt = $db->prepare('
        INSERT INTO visits (patient_id, visit_type, visit_date, chief_complaint, vital_signs, history_of_present_illness, physical_examination, diagnosis, notes, clinical_context, idempotency_key, created_by)
        VALUES (:patient_id, :visit_type, :visit_date, :chief_complaint, :vital_signs, :hpI, :pe, :diagnosis, :notes, :clinical_context, :idempotency_key, :created_by)
    ');
    
    $vitalSigns = isset($input['vitalSigns']) ? json_encode($input['vitalSigns']) : null;
    $clinicalContext = isset($input['clinicalContext']) && is_array($input['clinicalContext'])
        ? json_encode($input['clinicalContext'], JSON_UNESCAPED_UNICODE)
        : null;
    
    $rawVisitDate = $input['visitDate'] ?? date('Y-m-d');
    if (is_numeric($rawVisitDate)) {
        $timestamp = (float) $rawVisitDate;
        if ($timestamp >= 100000000000000000) {
            $timestamp /= 1000000000;
        } elseif ($timestamp >= 100000000000) {
            $timestamp /= 1000;
        }
        $rawVisitDate = date('Y-m-d', (int) round($timestamp));
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $rawVisitDate)) {
        $rawVisitDate = date('Y-m-d');
    }

    $stmt->execute([
        ':patient_id' => $patientId,
        ':visit_type' => $visitType,
        ':visit_date' => $rawVisitDate,
        ':chief_complaint' => $input['chiefComplaint'] ?? null,
        ':vital_signs' => $vitalSigns,
        ':hpI' => $input['historyOfPresentIllness'] ?? null,
        ':pe' => $input['physicalExamination'] ?? null,
        ':diagnosis' => $input['diagnosis'] ?? null,
        ':notes' => $input['notes'] ?? null,
        ':clinical_context' => $clinicalContext,
        ':idempotency_key' => $idempotencyKey ?: null,
        ':created_by' => $user['id'],
    ]);
    
    $visitId = (int)$db->lastInsertId();
    if ($responsibleProfile
        && doctorIdentityTableColumnExists($db, 'visits', 'responsible_doctor_profile_id')) {
        $db->prepare(
            'UPDATE visits SET responsible_doctor_profile_id=:doctor_profile_id WHERE id=:id'
        )->execute([
            ':doctor_profile_id' => (int) $responsibleProfile['id'],
            ':id' => $visitId,
        ]);
    }
    
    // Fetch created visit
    $fetchStmt = $db->prepare('SELECT v.*, u.full_name as doctor_name FROM visits v LEFT JOIN users u ON v.created_by = u.id WHERE v.id = :id');
    $fetchStmt->execute([':id' => $visitId]);
    $visit = $fetchStmt->fetch();
    
    // Decode vital_signs JSON
    if ($visit && isset($visit['vital_signs'])) {
        $visit['vital_signs'] = json_decode($visit['vital_signs'], true);
    }
    if ($visit && isset($visit['clinical_context'])) {
        $visit['clinical_context'] = json_decode((string) $visit['clinical_context'], true);
    }
    syncClinicalHistoryContext($db, $patientId, $visitId, $input['clinicalContext'] ?? null, (int) $user['id']);
    
    logAudit($user['id'], $visit['patient_id'], 'create', 'visit', $visitId);
    
    successResponse($visit, 'Visit created successfully');
    
} catch (\Exception $e) {
    error_log('Create visit error: ' . $e->getMessage());
    errorResponse('Failed to create visit', 500);
}
