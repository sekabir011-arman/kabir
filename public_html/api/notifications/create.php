<?php
/**
 * Notifications API - Create
 * 
 * POST /api/notifications/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['title', 'type']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}

try {
    $db = Database::getInstance();
    $patientId = isset($input['patient_id']) ? (int) $input['patient_id'] : (isset($input['patientId']) ? (int) $input['patientId'] : 0);
    $visitId = isset($input['visit_id']) ? (int) $input['visit_id'] : (isset($input['visitId']) ? (int) $input['visitId'] : 0);
    $prescriptionId = isset($input['prescription_id']) ? (int) $input['prescription_id'] : (isset($input['prescriptionId']) ? (int) $input['prescriptionId'] : 0);
    if ($patientId > 0) requirePatientScope($user, $patientId, 'view_assigned_patients');
    $role = strtolower((string) ($user['role'] ?? ''));
    $authorized = hasAnyPermission($user, ['view_assigned_patients', 'manage_patient_records', 'create_visit'])
        || in_array($role, ['nurse', 'doctor', 'consultant_doctor', 'professor', 'associate_professor', 'assistant_professor', 'registrar', 'assistant_registrar', 'intern_doctor', 'admin'], true);
    if (!$authorized) errorResponse('You are not authorized to create emergency notifications.', 403);

    $sourceKey = trim((string) ($input['source_key'] ?? $input['idempotencyKey'] ?? ''));
    if ($sourceKey === '' && $prescriptionId > 0) {
        $sourceKey = 'emergency-notification:' . $prescriptionId;
    }
    if ($sourceKey !== '') {
        $duplicate = $db->prepare('SELECT id FROM notifications WHERE source_key=:source_key LIMIT 1');
        $duplicate->execute([':source_key' => $sourceKey]);
        $existingId = (int) $duplicate->fetchColumn();
        if ($existingId > 0) {
            successResponse(['id' => $existingId, 'duplicate' => true], 'Existing notification returned');
            exit;
        }
    }
    
    $stmt = $db->prepare('
        INSERT INTO notifications (user_id, patient_id, visit_id, prescription_id, source_key, type, title, message, severity, link_url, created_by)
        VALUES (:user_id, :patient_id, :visit_id, :prescription_id, :source_key, :notif_type, :title, :message, :severity, :link_url, :created_by)
    ');
    $notificationType = strtolower(trim((string) $input['type']));
    if (!in_array($notificationType, ['alert','reminder','handover','lab_result','appointment','system','message','emergency'], true)) {
        $notificationType = 'alert';
    }
    if ($notificationType === 'emergency') $notificationType = 'alert';
    
    $stmt->execute([
        ':user_id' => isset($input['user_id']) ? (int)$input['user_id'] : null,
        ':patient_id' => $patientId ?: null,
        ':visit_id' => $visitId ?: null,
        ':prescription_id' => $prescriptionId ?: null,
        ':source_key' => $sourceKey ?: null,
        ':notif_type' => $notificationType,
        ':title' => $input['title'],
        ':message' => $input['message'] ?? null,
        ':severity' => in_array(strtolower((string) ($input['severity'] ?? 'info')), ['info','warning','critical','emergency'], true)
            ? strtolower((string) $input['severity'])
            : 'info',
        ':link_url' => $input['link_url'] ?? $input['link'] ?? null,
        ':created_by' => $user['id'],
    ]);
    
    $notificationId = (int)$db->lastInsertId();
    logAudit((int) $user['id'], $patientId ?: null, 'emergency_notification_created', 'notification', $notificationId, null, [
        'visit_id' => $visitId ?: null,
        'prescription_id' => $prescriptionId ?: null,
    ]);
    
    successResponse(['id' => $notificationId], 'Notification created');
} catch (\Exception $e) {
    error_log('Create notification error: ' . $e->getMessage());
    errorResponse('Failed to create notification', 500);
}
