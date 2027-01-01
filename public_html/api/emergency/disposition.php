<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();

$patientId = (int) ($input['patientId'] ?? $input['patient_id'] ?? 0);
$visitId = (int) ($input['visitId'] ?? $input['visit_id'] ?? 0);
$actionType = strtolower(trim((string) ($input['actionType'] ?? $input['action_type'] ?? '')));
$allowedActions = ['admit', 'refer', 'discharge', 'observe'];
if (!$patientId || !$visitId) errorResponse('Patient and emergency visit are required.', 422);
if (!in_array($actionType, $allowedActions, true)) errorResponse('Invalid emergency disposition.', 422);
requirePatientScope($user, $patientId, 'edit_visit');
if (!hasAnyPermission($user, ['edit_visit', 'manage_patient_records', 'create_visit'])) {
    errorResponse('You do not have permission to record an emergency disposition.', 403);
}

try {
    $db = Database::getInstance();
    $visit = $db->prepare('SELECT id, patient_id, visit_type FROM visits WHERE id=:id');
    $visit->execute([':id' => $visitId]);
    $visitRow = $visit->fetch();
    if (!$visitRow || (int) $visitRow['patient_id'] !== $patientId) {
        errorResponse('Emergency visit does not belong to this patient.', 409);
    }
    if ((string) $visitRow['visit_type'] !== 'emergency') {
        errorResponse('Disposition must be linked to an emergency visit.', 409);
    }

    $clinicalNotes = trim((string) ($input['clinicalNotes'] ?? $input['clinical_notes'] ?? ''));
    $destination = trim((string) ($input['destination'] ?? '')) ?: null;
    $admissionDetails = $input['admissionDetails'] ?? $input['admission_details'] ?? null;
    $prescriptionId = (int) ($input['prescriptionId'] ?? $input['prescription_id'] ?? 0) ?: null;
    $actionAt = trim((string) ($input['actionAt'] ?? $input['action_at'] ?? date('Y-m-d H:i:s')));
    $sourceKey = trim((string) ($input['idempotencyKey'] ?? $input['source_key'] ?? ''));
    if ($sourceKey === '') {
        $sourceKey = 'emergency-disposition:' . $patientId . ':' . $visitId . ':' . $actionType . ':' . hash('sha256', json_encode([
            $clinicalNotes, $destination, $admissionDetails, $prescriptionId,
        ]));
    }

    $db->beginTransaction();
    $dup = $db->prepare('SELECT id FROM emergency_dispositions WHERE source_key=:source_key LIMIT 1');
    $dup->execute([':source_key' => $sourceKey]);
    $existingId = (int) $dup->fetchColumn();
    if ($existingId > 0) {
        $db->rollBack();
        successResponse(['id' => $existingId, 'duplicate' => true], 'Existing disposition returned');
        exit;
    }

    $stmt = $db->prepare(
        'INSERT INTO emergency_dispositions
            (patient_id, visit_id, prescription_id, responsible_user_id, action_type,
             clinical_notes, destination, admission_details, source_key, action_at)
         VALUES
            (:patient_id, :visit_id, :prescription_id, :responsible_user_id, :action_type,
             :clinical_notes, :destination, :admission_details, :source_key, :action_at)'
    );
    $stmt->execute([
        ':patient_id' => $patientId,
        ':visit_id' => $visitId,
        ':prescription_id' => $prescriptionId,
        ':responsible_user_id' => (int) $user['id'],
        ':action_type' => $actionType,
        ':clinical_notes' => $clinicalNotes ?: null,
        ':destination' => $destination,
        ':admission_details' => is_array($admissionDetails)
            ? json_encode($admissionDetails, JSON_UNESCAPED_UNICODE)
            : null,
        ':source_key' => $sourceKey,
        ':action_at' => $actionAt,
    ]);
    $id = (int) $db->lastInsertId();
    logAudit((int) $user['id'], $patientId, 'emergency_disposition_' . $actionType, 'emergency_visit', $visitId, null, [
        'disposition_id' => $id,
        'destination' => $destination,
    ]);
    $db->commit();
    successResponse(['id' => $id, 'actionType' => $actionType], 'Emergency disposition saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Emergency disposition error: ' . $e->getMessage());
    errorResponse('Unable to save emergency disposition.', 500);
}
