<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$prescriptionId = (int) ($input['prescriptionId'] ?? $input['prescription_id'] ?? 0);
$drugName = trim((string) ($input['drugName'] ?? $input['drug_name'] ?? ''));
$allergen = trim((string) ($input['allergen'] ?? ''));
$warning = trim((string) ($input['warning'] ?? ''));
$justification = trim((string) ($input['justification'] ?? ''));
if (!$prescriptionId) errorResponse('Prescription ID is required.', 422);
if ($drugName === '' || $allergen === '' || $justification === '') {
    errorResponse('Drug, allergen, warning and explicit clinical justification are required.', 422);
}
if (!hasPermission($user, 'create_prescription') && !hasPermission($user, 'edit_prescription')) {
    errorResponse('You do not have permission to override an allergy warning.', 403);
}

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT id, patient_id, allergy_warning FROM prescriptions WHERE id=:id');
    $stmt->execute([':id' => $prescriptionId]);
    $rx = $stmt->fetch();
    if (!$rx) errorResponse('Prescription not found.', 404);
    $patientId = (int) $rx['patient_id'];
    requirePatientScope($user, $patientId, 'create_prescription');

    $patient = $db->prepare('SELECT allergies FROM patients WHERE id=:id');
    $patient->execute([':id' => $patientId]);
    $patientRow = $patient->fetch();
    $allergies = json_decode((string) ($patientRow['allergies'] ?? '[]'), true);
    if (!is_array($allergies)) $allergies = [];
    $matched = false;
    foreach ($allergies as $value) {
        $value = strtolower(trim((string) $value));
        $allergenLower = strtolower($allergen);
        if ($value !== '' && ($value === $allergenLower || str_contains($allergenLower, $value) || str_contains($value, $allergenLower))) {
            $matched = true;
            break;
        }
    }
    if (!$matched) errorResponse('The allergy override is not supported by the patient allergy record.', 409);

    $override = [
        'drugName' => $drugName,
        'allergen' => $allergen,
        'warning' => $warning ?: 'Patient allergy warning matched prescribed drug.',
        'justification' => $justification,
        'overriddenByUserId' => (int) $user['id'],
        'overriddenAt' => date('Y-m-d H:i:s'),
    ];
    $db->beginTransaction();
    $db->prepare('UPDATE prescriptions SET allergy_override=:override, updated_at=NOW() WHERE id=:id')
        ->execute([
            ':override' => json_encode($override, JSON_UNESCAPED_UNICODE),
            ':id' => $prescriptionId,
        ]);
    $db->prepare(
        'INSERT INTO prescription_events (prescription_id, actor_user_id, action, reason, metadata)
         VALUES (:prescription_id, :actor_user_id, :action, :reason, :metadata)'
    )->execute([
        ':prescription_id' => $prescriptionId,
        ':actor_user_id' => (int) $user['id'],
        ':action' => 'allergy_override',
        ':reason' => $justification,
        ':metadata' => json_encode($override, JSON_UNESCAPED_UNICODE),
    ]);
    logAudit((int) $user['id'], $patientId, 'allergy_override', 'prescription', $prescriptionId, null, $override);
    $db->commit();
    successResponse(['override' => $override], 'Allergy override audited');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Allergy override error: ' . $e->getMessage());
    errorResponse('Unable to record allergy override.', 500);
}
