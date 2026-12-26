<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();

try {
    $db = Database::getInstance();
    $sqlFile = __DIR__ . '/001_create_navigation.sql';
    if (!is_readable($sqlFile)) {
        errorResponse('Navigation defaults migration is unavailable.', 500);
    }
    $clinicalDefaultsSql = file_get_contents(__DIR__ . '/002_clinical_navigation.sql');
    if (!is_string($clinicalDefaultsSql) || trim($clinicalDefaultsSql) === '') {
        errorResponse('Clinical navigation defaults migration is unavailable.', 500);
    }

    $db->beginTransaction();
    foreach (array_filter(array_map('trim', explode(';', $clinicalDefaultsSql))) as $statement) {
        if ($statement !== '') {
            $db->exec($statement);
        }
    }

    $sectionDefaults = [
        'clinical_overview' => ['Clinical Overview', 10],
        'patients' => ['Patients', 20],
        'opd_appointments' => ['OPD & Appointments', 30],
        'ipd_admissions' => ['IPD & Admissions', 40],
        'prescriptions' => ['Prescriptions', 50],
        'clinical_records' => ['Clinical Records', 60],
        'investigations' => ['Investigations', 70],
        'ward_medication' => ['Ward & Medication', 80],
        'reports' => ['Reports', 90],
        'profile' => ['My Profile', 100],
        'workspace' => ['My Workspace', 10],
        'clinical_care' => ['Clinical Care', 20],
        'learning_tools' => ['Learning & Tools', 30],
        'administration' => ['Administration', 40],
        'account' => ['My Account', 50],
    ];
    foreach ($sectionDefaults as $key => [$label, $order]) {
        $stmt = $db->prepare(
            'UPDATE app_navigation_sections
             SET section_label=:label, section_order=:sort_order, is_active=1
             WHERE section_key=:key AND is_system=1'
        );
        $stmt->execute([':label' => $label, ':sort_order' => $order, ':key' => $key]);
    }

    $items = [
        ['dashboard', 'Dashboard', '/Dashboard', 'layout-dashboard', 'clinical_overview', 10, null],
        ['patients', 'My Patients', '/Patients', 'users', 'patients', 10, 'view_assigned_patients|view_all_patients|register_patient|view_patients'],
        ['appointments', 'Appointment Management', '/Staff/Appointments', 'calendar-days', 'opd_appointments', 10, 'view_appointments'],
        ['bed_management', 'Bed Management', '/BedManagement', 'bed-double', 'ipd_admissions', 10, 'view_beds|manage_beds|view_admissions|admit_patient'],
        ['clinical_records', 'Patient Records', '/PatientProfile', 'clipboard-list', 'clinical_records', 10, 'view_assigned_patients|view_all_patients|view_patients|manage_patient_records'],
        ['ward_round', 'Ward Round', '/WardRound', 'activity', 'ward_medication', 10, 'view_assigned_patients|view_all_patients|view_patients|view_admissions'],
        ['prescriptions', 'Prescriptions', '/EmergencyPrescription', 'file-text', 'prescriptions', 10, 'create_prescription|edit_prescription|view_prescriptions'],
        ['investigations', 'Investigations', '/InvestigationPayment', 'flask-conical', 'investigations', 10, 'view_results|order_investigations|complete_investigations|update_investigation_results'],
        ['registrar_dashboard', 'Admissions & Discharge', '/RegistrarDashboard', 'bed-double', 'ipd_admissions', 20, 'view_admissions'],
        ['medical_calculators', 'Medical Calculators', '/MedicalCalculators', 'calculator', 'learning_tools', 10, null],
        ['payments', 'Payments', '/OutstandingBalances', 'wallet', 'administration', 10, 'view_finances|view_all_finances|manage_finances'],
        ['appointment_payment', 'Appointment Payment', '/AppointmentPayment', 'credit-card', 'administration', 11, 'process_payments|manage_finances'],
        ['procedure_payment', 'Procedure Payment', '/ProcedurePayment', 'receipt', 'administration', 12, 'process_payments|manage_finances'],
        ['other_payments', 'Other Payments', '/OtherPayment', 'receipt', 'administration', 13, 'process_payments|manage_finances'],
        ['total_income', 'Total Income', '/TotalIncome', 'wallet', 'administration', 14, 'view_finances|view_all_finances|manage_finances'],
        ['staff', 'Staff', '/Staff', 'stethoscope', 'administration', 20, 'view_staff_directory'],
        ['audit_log', 'Audit Log', '/AuditLog', 'shield-check', 'administration', 30, 'view_audit_logs'],
        ['settings', 'Settings', '/Settings', 'settings', 'administration', 50, 'manage_settings'],
    ];

    foreach ($items as [$key, $label, $route, $icon, $sectionKey, $sort, $permission]) {
        $section = $db->prepare('SELECT id FROM app_navigation_sections WHERE section_key=:key');
        $section->execute([':key' => $sectionKey]);
        $sectionId = (int) $section->fetchColumn();
        $stmt = $db->prepare(
            'UPDATE app_navigation_items i
             JOIN app_navigation_sections s ON s.id=:section_id
             SET i.label=:label, i.route_path=:route, i.icon_key=:icon,
                 i.section_id=:section_id, i.sort_order=:sort_order,
                 i.required_permission=:permission, i.is_active=1
             WHERE i.menu_key=:key AND i.is_system=1'
        );
        $stmt->execute([
            ':label' => $label, ':route' => $route, ':icon' => $icon,
            ':section_id' => $sectionId, ':sort_order' => $sort,
            ':permission' => $permission, ':key' => $key,
        ]);
    }

    navigationAudit($db, $user, 'restore_defaults', null, [], ['restored' => true]);
    $db->commit();
    successResponse(['restored' => true], 'Default navigation restored');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-restore-defaults.php: ' . $e->getMessage());
    errorResponse('Unable to restore default navigation.', 500);
}
