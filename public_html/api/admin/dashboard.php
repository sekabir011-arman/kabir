<?php
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
requireSuperAdmin();

try {
    $db = Database::getInstance();
    $count = static function (string $sql) use ($db): int {
        return (int) $db->query($sql)->fetchColumn();
    };

    $counts = [
        'active_patients' => $count(
            "SELECT COUNT(*) FROM patients WHERE is_demo=0 AND status='Active' AND archived_at IS NULL"
        ),
        'active_doctors' => $count(
            "SELECT COUNT(*) FROM users
             WHERE role IN ('doctor','consultant_doctor','assistant_professor','associate_professor','professor')
               AND is_active=1 AND registration_status='approved' AND is_demo=0"
        ),
        'active_staff' => $count(
            "SELECT COUNT(*) FROM staff_profiles sp
             JOIN users u ON u.id=sp.user_id
             WHERE sp.employment_status='active' AND sp.is_demo=0
               AND u.is_active=1 AND u.registration_status='approved' AND u.is_demo=0"
        ),
        'appointments_today' => $count(
            "SELECT COUNT(*) FROM appointments
             WHERE is_demo=0 AND appointment_date=CURRENT_DATE
               AND status NOT IN ('cancelled','rejected','no_show')"
        ),
        'pending_appointments' => $count(
            "SELECT COUNT(*) FROM appointments
             WHERE is_demo=0 AND status IN ('requested','pending_confirmation')"
        ),
        'published_classrooms' => $count(
            "SELECT COUNT(*) FROM classroom_courses WHERE is_demo=0 AND status='published'"
        ),
        'approved_classroom_students' => $count(
            "SELECT COUNT(*) FROM classroom_students WHERE is_demo=0 AND status='approved'"
        ),
        'pending_approvals' => [
            'staff_and_doctor_accounts' => $count(
                "SELECT COUNT(*) FROM users WHERE is_demo=0 AND registration_status='pending'"
            ),
            'patient_accounts' => $count(
                "SELECT COUNT(*) FROM patient_login WHERE is_demo=0 AND status='pending'"
            ),
            'classroom_students' => $count(
                "SELECT COUNT(*) FROM classroom_students WHERE is_demo=0 AND status='pending'"
            ),
            'doctor_profile_links' => $count(
                "SELECT COUNT(*) FROM doctor_profile_link_requests WHERE status='pending'"
            ),
            'classroom_enrollments' => $count(
                "SELECT COUNT(*) FROM classroom_enrollment_requests WHERE is_demo=0 AND status='pending'"
            ),
            'administrator_access' => $count(
                "SELECT COUNT(*) FROM admin_access_requests WHERE status='pending'"
            ),
        ],
    ];
    $counts['pending_approvals']['total'] = array_sum($counts['pending_approvals']);

    $revenue = $db->query(
        "SELECT currency, COALESCE(SUM(net_amount),0) AS total
         FROM payments
         WHERE is_demo=0 AND status='completed'
           AND payment_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
           AND payment_date < DATE_ADD(LAST_DAY(CURRENT_DATE), INTERVAL 1 DAY)
         GROUP BY currency
         ORDER BY currency"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($revenue as &$row) {
        $row['total'] = (float) $row['total'];
    }
    unset($row);

    $activity = $db->query(
        "SELECT id, action, entity_type, entity_id, created_at
         FROM audit_logs
         WHERE entity_type IN (
           'admin','admin_role','admin_access_request','frontpage',
           'footer_config','footer_social_link','footer_quick_link','footer_opening_hours',
           'doctor_profile','doctor_cv','doctor_cv_pdf','doctor_chamber','doctor_photograph',
           'announcement','homepage_announcement','about_content','clinic_page_content',
           'app_navigation','navigation_item','public_navigation','public_navigation_item',
           'clinic_gallery_image','clinic_gallery_category','testimonial',
           'learning_video','classroom_course','classroom_exam','classroom_class',
           'classroom_lesson','classroom_module','classroom_announcement'
         )
         ORDER BY created_at DESC
         LIMIT 8"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($activity as &$item) {
        $item['id'] = (int) $item['id'];
        $item['entity_id'] = $item['entity_id'] === null ? null : (int) $item['entity_id'];
    }
    unset($item);

    successResponse([
        'generated_at' => date(DATE_ATOM),
        'counts' => $counts,
        'monthly_revenue' => $revenue,
        'recent_activity' => $activity,
        'monitoring_gaps' => [
            'External service health and required-secret checks are not configured.',
            'Failed administrative operations are not recorded in a dedicated event stream.',
            'Legacy audit records do not reliably identify canonical Super Admin actors.',
        ],
        'not_integrated' => [
            'Classroom editing and student approvals: current APIs mix admin identity with instructor-profile assumptions.',
            'Staff onboarding, attendance, and leave: the existing screen mixes legacy user-session and account workflows.',
            'Patient, clinical, appointment, and finance detail: access remains in existing patient-scoped and permission-gated workspaces.',
            'Generic upload browser and archive/restore: no verified general listing and recovery workflow is available.',
        ],
    ], 'Super Admin dashboard retrieved');
} catch (Throwable $e) {
    error_log('Super Admin dashboard failed: ' . $e->getMessage());
    errorResponse('Could not load Super Admin dashboard data.', 500);
}
