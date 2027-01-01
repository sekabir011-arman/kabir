<?php

$tree = $argv[1] ?? 'main';
$mode = $argv[2] ?? 'suite';

if (!in_array($tree, ['main', 'nested'], true)) {
    fwrite(STDERR, "Invalid API tree.\n");
    exit(1);
}

$mainPolicy = dirname(__DIR__) . '/auth/policy.php';
$nestedMiddleware = dirname(__DIR__, 2) . '/public_html/api/auth/middleware.php';
$clinicalRolePermissions = dirname(__DIR__) . '/auth/clinical_role_permissions.php';
if (!is_file($mainPolicy)) {
    fwrite(STDERR, "Authorization policy not found.\n");
    exit(1);
}
if (!is_file($clinicalRolePermissions)) {
    fwrite(STDERR, "Clinical role permission defaults not found.\n");
    exit(1);
}
if ($tree === 'nested' && !is_file($nestedMiddleware)) {
    fwrite(STDERR, "Nested middleware not found.\n");
    exit(1);
}

require_once $clinicalRolePermissions;

if (!function_exists('errorResponse')) {
    function errorResponse(string $message, int $statusCode = 400, mixed $errors = null): void {
        http_response_code($statusCode);
        fwrite(STDOUT, json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ]));
        exit(0);
    }
}

if (!function_exists('isCanonicalSuperAdmin')) {
    function isCanonicalSuperAdmin(array $user): bool {
        return ($user['session_type'] ?? '') === 'admin_content'
            && ($user['role'] ?? '') === 'super_admin';
    }
}

if (!function_exists('getParam')) {
    function getParam(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $_POST[$key] ?? $default;
    }
}

if (!function_exists('hasPermission')) {
    function hasPermission(array $user, string $permission): bool {
        if (!isSessionRoleConsistent($user)) {
            return false;
        }

        $permissions = [
            'admin' => [
                'manage_users', 'manage_settings', 'view_all_patients',
                'view_all_finances', 'manage_beds', 'view_audit_logs',
                'export_data', 'delete_data', 'manage_patient_accounts',
                'manage_patient_records', 'manage_homepage_content',
                'manage_hero_section',
            ],
        ];

        $rolePermissions = clinicalRolePermissionDefaults();
        return in_array($permission, $permissions[$user['role']] ?? [], true)
            || in_array($permission, $rolePermissions[$user['role']] ?? [], true);
    }
}

require_once $mainPolicy;

if (str_starts_with($mode, 'content-admin-denied-')) {
    register_shutdown_function(static function (): void {
        echo "\nHTTP_STATUS=" . http_response_code();
    });
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = match ($mode) {
        'content-admin-denied-child' => '/api/staff/list.php',
        'content-admin-denied-frontpage' => '/api/frontpage/save.php',
        'content-admin-denied-frontpage-migration' => '/api/frontpage/migrate.php',
        'content-admin-denied-about' => '/api/content/about-admin.php',
        'content-admin-denied-clinic-page' => '/api/content/clinic-page-admin.php',
        default => throw new InvalidArgumentException('Unknown denied endpoint scenario.'),
    };
    authorizeApiEndpoint([
        'id' => 7,
        'role' => 'admin_content',
        'session_type' => 'admin_content',
    ]);
    fwrite(STDERR, "Content Admin unexpectedly authorized.\n");
    exit(2);
}

if ($mode === 'public-upload-denied-staff') {
    register_shutdown_function(static function (): void {
        echo "\nHTTP_STATUS=" . http_response_code();
    });
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_NAME'] = '/api/upload/index.php';
    $_POST['sub_dir'] = 'frontpage';
    authorizeApiEndpoint([
        'id' => 2,
        'role' => 'doctor',
        'session_type' => 'user',
    ]);
    fwrite(STDERR, "Staff user unexpectedly authorized for public website uploads.\n");
    exit(2);
}

if (in_array($mode, ['super-admin-denied-clinical', 'super-admin-denied-finance'], true)) {
    register_shutdown_function(static function (): void {
        echo "\nHTTP_STATUS=" . http_response_code();
    });
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = $mode === 'super-admin-denied-clinical'
        ? '/api/patients/overview.php'
        : '/api/payments/list.php';
    authorizeApiEndpoint([
        'id' => 1,
        'role' => 'super_admin',
        'session_type' => 'admin_content',
    ]);
    fwrite(STDERR, "Super Admin unexpectedly authorized for a clinical or finance API.\n");
    exit(2);
}

function check(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function runScenario(string $tree, string $scenario): string {
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, __FILE__, $tree, $scenario],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not launch authorization scenario.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    check($exitCode === 0, "Scenario {$scenario} failed: {$stderr}{$stdout}");
    return $stdout;
}

$contentAdmin = ['id' => 7, 'role' => 'admin_content', 'session_type' => 'admin_content'];
$superAdmin = ['id' => 1, 'role' => 'super_admin', 'session_type' => 'admin_content'];
$systemAdmin = ['id' => 1, 'role' => 'admin', 'session_type' => 'user'];
$rbacAdmin = ['id' => 3, 'role' => 'admin', 'session_type' => 'admin_content', 'rbac_account_type' => 'admin_account'];
$clinicalUser = ['id' => 2, 'role' => 'medical_officer', 'session_type' => 'user'];
$consultantDoctor = ['id' => 8, 'role' => 'consultant_doctor', 'session_type' => 'user'];
$doctor = ['id' => 11, 'role' => 'doctor', 'session_type' => 'user'];
$assistantProfessor = ['id' => 3, 'role' => 'assistant_professor', 'session_type' => 'user'];
$associateProfessor = ['id' => 9, 'role' => 'associate_professor', 'session_type' => 'user'];
$professor = ['id' => 10, 'role' => 'professor', 'session_type' => 'user'];
$internDoctor = ['id' => 4, 'role' => 'intern_doctor', 'session_type' => 'user'];
$nurse = ['id' => 5, 'role' => 'nurse', 'session_type' => 'user'];
$registrar = ['id' => 6, 'role' => 'registrar', 'session_type' => 'user'];
$assistantRegistrar = ['id' => 7, 'role' => 'assistant_registrar', 'session_type' => 'user'];

check(isSessionRoleConsistent($contentAdmin), 'Content Admin session identity is accepted.');
check(isSessionRoleConsistent($superAdmin), 'Super Admin role is accepted on an administrator session.');
check(isSessionRoleConsistent($systemAdmin), 'Full System Admin session identity is accepted.');
check(isSessionRoleConsistent($rbacAdmin), 'RBAC administrator role is accepted only with its server-assigned account type.');
check(!isSessionRoleConsistent(['role' => 'admin_content', 'session_type' => 'user']), 'Content Admin cannot impersonate a system user.');
check(!isSessionRoleConsistent(['role' => 'admin', 'session_type' => 'admin_content']), 'System Admin cannot use a Content Admin session.');
check(!hasPermission($contentAdmin, 'manage_homepage_content'), 'Ordinary Content Admin cannot manage website content.');
check(!hasPermission($contentAdmin, 'manage_hero_section'), 'Content Admin cannot manage the Hero section.');
check(!hasPermission($contentAdmin, 'manage_settings'), 'Content Admin cannot manage system settings.');
check(!hasPermission($contentAdmin, 'view_all_patients'), 'Content Admin cannot view patient records.');
check(hasPermission($systemAdmin, 'manage_settings'), 'Full System Admin retains system settings permission.');
check(hasPermission($systemAdmin, 'manage_hero_section'), 'Full System Admin can manage the Hero section.');
check(hasPermission($clinicalUser, 'view_assigned_patients'), 'Clinical role retains assigned-patient access.');
check(!hasPermission($clinicalUser, 'view_all_patients'), 'Medical Officers remain limited to assigned patients.');
check(hasPermission($assistantProfessor, 'view_assigned_patients'), 'Assistant Professors retain assigned-patient access.');
check(!hasPermission($assistantProfessor, 'view_all_patients'), 'Assistant Professors cannot view all patients by default.');
check(hasPermission($assistantProfessor, 'approve_prescription'), 'Assistant Professors can approve intern prescriptions.');
check(!hasPermission($assistantProfessor, 'manage_users'), 'Assistant Professors are not granted administrator permissions.');
check(!hasPermission($assistantProfessor, 'manage_settings'), 'Assistant Professors are not granted system settings access.');
check(!hasPermission($assistantProfessor, 'view_audit_logs'), 'Assistant Professors are not granted unrestricted audit log access.');
check(hasPermission($consultantDoctor, 'view_all_patients'), 'Consultant Doctors retain all-patient access.');
check(hasPermission($doctor, 'view_all_patients'), 'Doctors retain all-patient access.');
check(hasPermission($associateProfessor, 'approve_prescription'), 'Associate Professors can approve intern prescriptions.');
check(!hasPermission($associateProfessor, 'view_all_patients'), 'Associate Professors remain limited to assigned patients.');
check(hasPermission($professor, 'approve_prescription'), 'Professors can approve intern prescriptions.');
check(!hasPermission($professor, 'view_all_patients'), 'Professors remain limited to assigned patients.');
check(hasPermission($internDoctor, 'view_prescriptions'), 'Intern Doctors can view prescription records.');
check(!hasPermission($internDoctor, 'approve_prescription'), 'Intern Doctors cannot approve prescriptions.');
check(hasPermission($nurse, 'record_vitals'), 'Nurses can record vitals.');
check(!hasPermission($nurse, 'create_prescription'), 'Nurses cannot prescribe medication.');
check(hasPermission($registrar, 'view_all_patients'), 'Registrars retain their all-patient access.');
check(!hasPermission($assistantRegistrar, 'view_all_patients'), 'Assistant Registrars remain limited to assigned patients.');
check(!hasPermission($clinicalUser, 'manage_users'), 'Clinical role is not granted staff administration.');
foreach ([
    $doctor, $consultantDoctor, $assistantProfessor, $associateProfessor, $professor,
    $clinicalUser, $internDoctor, $nurse, $assistantRegistrar, $registrar,
] as $clinicalRole) {
    check(hasPermission($clinicalRole, 'view_assigned_patients'), 'Clinical roles can access assigned patients.');
    check(hasPermission($clinicalRole, 'view_appointments'), 'Clinical roles retain appointment visibility.');
    check(hasPermission($clinicalRole, 'view_prescriptions'), 'Clinical roles retain prescription viewing.');
}

$_SERVER['SCRIPT_NAME'] = '/api/frontpage/save.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'frontpage/save.php', 'Endpoint path is resolved for policy checks.');

$_SERVER['SCRIPT_NAME'] = '/api/frontpage/migrate.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'frontpage/migrate.php', 'Super Admin can run the protected legacy front-page migration.');

$_SERVER['SCRIPT_NAME'] = '/api/content/about-admin.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'content/about-admin.php', 'Super Admin can access About management.');

$_SERVER['SCRIPT_NAME'] = '/api/content/clinic-page-admin.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'content/clinic-page-admin.php', 'Super Admin can access clinic page management.');

$_SERVER['SCRIPT_NAME'] = '/api/admin/dashboard.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'admin/dashboard.php', 'Super Admin can access the aggregate dashboard endpoint.');

$_SERVER['SCRIPT_NAME'] = '/api/admin/roles/assign_permissions.php';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'admin/roles/assign_permissions.php', 'Super Admin can access the protected role editor.');

$_SERVER['SCRIPT_NAME'] = '/api/upload/index.php';
$_POST['sub_dir'] = 'frontpage';
authorizeApiEndpoint($superAdmin);
check(currentApiEndpoint() === 'upload/index.php', 'Super Admin can upload public website content.');

$_SERVER['SCRIPT_NAME'] = '/api/prescriptions/list.php';
authorizeApiEndpoint($assistantProfessor);
$_SERVER['SCRIPT_NAME'] = '/api/admissions/list.php';
authorizeApiEndpoint($assistantProfessor);
check(currentApiEndpoint() === 'admissions/list.php', 'Assistant Professor has authorized admission read access.');

$contentDeniedResponse = runScenario($tree, 'content-admin-denied-child');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin receives HTTP 403 for staff APIs.');
$contentDeniedResponse = runScenario($tree, 'content-admin-denied-frontpage');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin receives HTTP 403 for front-page writes.');
$contentDeniedResponse = runScenario($tree, 'content-admin-denied-frontpage-migration');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin cannot run the legacy front-page migration.');
$contentDeniedResponse = runScenario($tree, 'content-admin-denied-about');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin receives HTTP 403 for About management.');
$contentDeniedResponse = runScenario($tree, 'content-admin-denied-clinic-page');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin receives HTTP 403 for clinic page management.');
$publicUploadDeniedResponse = runScenario($tree, 'public-upload-denied-staff');
check(str_contains($publicUploadDeniedResponse, 'HTTP_STATUS=403'), 'Staff users cannot upload public website content.');
$clinicalDeniedResponse = runScenario($tree, 'super-admin-denied-clinical');
check(str_contains($clinicalDeniedResponse, 'HTTP_STATUS=403'), 'Super Admin sessions cannot access clinical APIs through the control centre.');
$financeDeniedResponse = runScenario($tree, 'super-admin-denied-finance');
check(str_contains($financeDeniedResponse, 'HTTP_STATUS=403'), 'Super Admin sessions cannot access finance detail APIs through the control centre.');

echo strtoupper($tree) . " authorization checks passed.\n";
