<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();

try {
    $db = Database::getInstance();
    $patientId = (int) getParam('patient_id', getParam('patientId', 0));
    if (($user['session_type'] ?? '') === 'patient') {
        $patientId = (int) ($user['patient_id'] ?? 0);
    }
    if ($patientId < 1) errorResponse('Patient ID is required.', 422);
    requirePatientReadScope($user, $patientId, 'view_patients');

    $tableExists = function(string $table) use ($db): bool {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM information_schema.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table
        ");
        $stmt->execute([':table' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $patientStmt = $db->prepare("
        SELECT id, full_name, name_bn, register_number, gender, date_of_birth,
               phone, email, blood_group, photo_url, status
        FROM patients WHERE id=:id
    ");
    $patientStmt->execute([':id' => $patientId]);
    $patient = $patientStmt->fetch();
    if (!$patient) errorResponse('Patient not found.', 404);

    $appointments = [];
    if ($tableExists('appointments') && hasPermission($user, 'view_appointments')) {
        $stmt = $db->prepare("
            SELECT id, request_number, appointment_date, appointment_time, type, status, doctor_id
            FROM appointments
            WHERE patient_id=:patient_id
              AND status NOT IN ('cancelled','no_show')
            ORDER BY appointment_date DESC, appointment_time DESC
            LIMIT 10
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $appointments = $stmt->fetchAll();
    }

    $latestVitals = null;
    if ($tableExists('vital_signs') && hasPermission($user, 'view_vitals')) {
        $stmt = $db->prepare("
            SELECT * FROM vital_signs
            WHERE patient_id=:patient_id
            ORDER BY recorded_at DESC, id DESC
            LIMIT 1
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $latestVitals = $stmt->fetch() ?: null;
    }

    $prescriptions = [];
    if ($tableExists('prescriptions') && hasPermission($user, 'view_prescriptions')) {
        $where = "WHERE patient_id=:patient_id";
        $params = [':patient_id' => $patientId];
        if (($user['session_type'] ?? '') === 'patient') {
            $where .= " AND status IN ('issued','cancelled','superseded')";
        }
        $stmt = $db->prepare("
            SELECT id, prescription_date, diagnosis, status
            FROM prescriptions {$where}
            ORDER BY prescription_date DESC, id DESC
            LIMIT 10
        ");
        $stmt->execute($params);
        $prescriptions = $stmt->fetchAll();
    }

    $investigations = [];
    $canViewInvestigations = hasPermission($user, 'view_results')
        || hasPermission($user, 'view_investigation_results')
        || ($user['session_type'] ?? '') === 'patient';
    if ($tableExists('investigations') && $canViewInvestigations) {
        $patientWhere = '';
        $patientParams = [':patient_id' => $patientId];
        if (($user['session_type'] ?? '') === 'patient'
            && $tableExists('investigation_results')) {
            $patientWhere = " AND EXISTS (
                SELECT 1 FROM investigation_results ir
                WHERE ir.investigation_id=i.id
                  AND ir.released_at IS NOT NULL
            )";
        }
        $stmt = $db->prepare("
            SELECT i.id, i.test_name, i.status, i.ordered_at, i.payment_status
            FROM investigations i
            WHERE i.patient_id=:patient_id {$patientWhere}
            ORDER BY i.ordered_at DESC, i.id DESC
            LIMIT 10
        ");
        $stmt->execute($patientParams);
        $investigations = $stmt->fetchAll();
        if (($user['session_type'] ?? '') === 'patient') {
            foreach ($investigations as &$investigation) {
                unset($investigation['payment_status']);
            }
            unset($investigation);
        }
    }

    $procedures = [];
    if ($tableExists('procedure_orders') && hasPermission($user, 'view_procedure_orders')) {
        $stmt = $db->prepare("
            SELECT id, procedure_name_snapshot, planned_at, clinical_status,
                   performed_at, patient_visible, follow_up_instructions
            FROM procedure_orders
            WHERE patient_id=:patient_id
            ORDER BY COALESCE(performed_at,planned_at,created_at) DESC
            LIMIT 10
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $procedures = $stmt->fetchAll();
        if (($user['session_type'] ?? '') === 'patient') {
            $procedures = array_values(array_filter($procedures, fn($row) =>
                (int) ($row['patient_visible'] ?? 0) === 1
            ));
        }
    }

    $referrals = [];
    if ($tableExists('patient_referrals')
        && (hasPermission($user, 'view_patients')
            || hasPermission($user, 'view_assigned_patients')
            || hasPermission($user, 'view_all_patients')
            || ($user['session_type'] ?? '') === 'patient')) {
        $stmt = $db->prepare("
            SELECT id, referral_type, referral_destination_department,
                   receiving_facility, priority, referral_date, status, patient_visible
            FROM patient_referrals
            WHERE patient_id=:patient_id
            ORDER BY referral_date DESC, id DESC
            LIMIT 10
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $referrals = $stmt->fetchAll();
        if (($user['session_type'] ?? '') === 'patient') {
            $referrals = array_values(array_filter($referrals, fn($row) =>
                (int) ($row['patient_visible'] ?? 0) === 1
                && (string) $row['status'] !== 'draft'
            ));
        }
    }

    $admission = null;
    if ($tableExists('admissions') && hasPermission($user, 'view_admissions')) {
        $stmt = $db->prepare("
            SELECT id, admission_date, department, ward, bed_number, status
            FROM admissions
            WHERE patient_id=:patient_id
              AND status NOT IN ('discharged','cancelled')
            ORDER BY admission_date DESC, id DESC
            LIMIT 1
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $admission = $stmt->fetch() ?: null;
    }

    $financial = null;
    if ($tableExists('invoices') && hasPermission($user, 'view_finances')) {
        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN status!='cancelled' THEN due_amount ELSE 0 END),0) AS outstanding,
                COUNT(*) AS invoice_count
            FROM invoices
            WHERE patient_id=:patient_id
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $financial = $stmt->fetch();
    }

    successResponse([
        'patient' => $patient,
        'current_admission' => $admission,
        'appointments' => $appointments,
        'latest_vitals' => $latestVitals,
        'prescriptions' => $prescriptions,
        'investigations' => $investigations,
        'procedures' => $procedures,
        'referrals' => $referrals,
        'financial' => $financial,
    ], 'Patient dashboard summary loaded');
} catch (Throwable $e) {
    error_log('Patient dashboard summary error: ' . $e->getMessage());
    errorResponse('Unable to load patient dashboard summary.', 500);
}
