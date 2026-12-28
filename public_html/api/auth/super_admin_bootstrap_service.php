<?php

const SUPER_ADMIN_REQUIRED_PERMISSIONS = [
    'view_admins',
    'create_admin',
    'edit_admin',
    'manage_users',
    'manage_roles',
    'manage_permissions',
    'manage_settings',
    'manage_navigation',
    'view_audit_logs',
    'manage_audit',
    'manage_sessions',
    'manage_patient_accounts',
    'view_staff',
    'create_staff',
    'edit_staff',
    'deactivate_staff',
    'manage_announcements',
    'manage_hero_section',
];

const SUPER_ADMIN_REQUIRED_SCHEMA = [
    'admin_accounts' => [
        'id', 'username', 'password_hash', 'display_name', 'is_active',
        'approval_status', 'approved_at', 'last_login_at',
    ],
    'admin_roles' => ['id', 'name', 'slug', 'description', 'is_system', 'is_active'],
    'admin_permissions' => ['id', 'key_name', 'is_active'],
    'admin_role_permissions' => ['role_id', 'permission_id'],
    'admin_account_roles' => ['account_type', 'account_id', 'role_id'],
    'super_admin_bootstrap_lock' => ['id', 'account_id'],
    'admin_permission_overrides' => ['account_type', 'account_id', 'permission_id', 'effect'],
    'admin_sessions' => [
        'admin_id', 'token', 'token_hash', 'ip_address', 'user_agent',
        'expires_at', 'last_activity',
    ],
    'user_sessions' => [
        'user_id', 'token', 'token_hash', 'ip_address', 'user_agent',
        'expires_at', 'last_activity',
    ],
    'patient_sessions' => [
        'patient_login_id', 'token', 'token_hash', 'ip_address', 'user_agent',
        'expires_at', 'last_activity',
    ],
    'auth_sessions' => [
        'account_type', 'account_id', 'token_hash', 'ip_address', 'user_agent',
        'expires_at', 'last_activity', 'revoked_at',
    ],
    'audit_logs' => [
        'user_id', 'patient_id', 'action', 'entity_type', 'entity_id',
        'old_values', 'new_values', 'ip_address', 'user_agent',
    ],
];

const SUPER_ADMIN_HEALTH_MODULES = [
    ['id' => 'super-admin-dashboard', 'name' => 'Super Admin dashboard', 'route' => '/Admin', 'endpoint' => 'dashboard/summary.php', 'probe' => 'dashboard/summary.php', 'public' => false, 'tables' => ['admin_accounts', 'admin_roles', 'admin_account_roles', 'users', 'appointments']],
    ['id' => 'doctor-dashboard', 'name' => 'Doctor dashboard', 'route' => '/Dashboard', 'endpoint' => 'dashboard/summary.php', 'probe' => 'dashboard/summary.php', 'public' => false, 'tables' => ['users', 'patients', 'appointments', 'admissions']],
    ['id' => 'consultant-dashboard', 'name' => 'Consultant dashboard', 'route' => '/Dashboard', 'endpoint' => 'dashboard/summary.php', 'probe' => 'dashboard/summary.php', 'public' => false, 'tables' => ['users', 'patients', 'patient_consultants', 'appointments']],
    ['id' => 'assistant-professor-dashboard', 'name' => 'Assistant Professor dashboard', 'route' => '/Dashboard', 'endpoint' => 'dashboard/summary.php', 'probe' => 'dashboard/summary.php', 'public' => false, 'tables' => ['users', 'patients', 'patient_consultants', 'appointments']],
    ['id' => 'nurse-dashboard', 'name' => 'Nurse dashboard', 'route' => '/Dashboard', 'endpoint' => 'dashboard/summary.php', 'probe' => 'dashboard/summary.php', 'public' => false, 'tables' => ['users', 'patients', 'appointments', 'prescriptions']],
    ['id' => 'patient-dashboard', 'name' => 'Patient dashboard', 'route' => '/PatientProfile', 'endpoint' => 'patient-dashboard/summary.php', 'probe' => 'patient-dashboard/summary.php', 'public' => false, 'tables' => ['patients', 'patient_login', 'appointments', 'prescriptions', 'vital_signs']],
    ['id' => 'accountant-dashboard', 'name' => 'Accountant dashboard', 'route' => '/TotalIncome', 'endpoint' => 'payments/total-income.php', 'probe' => 'payments/total-income.php', 'public' => false, 'tables' => ['payments', 'invoices', 'financial_refunds', 'payment_allocations']],
    ['id' => 'appointments', 'name' => 'Appointment management', 'route' => '/Staff/Appointments', 'endpoint' => 'appointments/list.php', 'probe' => 'appointments/list.php', 'public' => false, 'tables' => ['appointments', 'appointment_status_history', 'patients']],
    ['id' => 'prescriptions', 'name' => 'Prescription management', 'route' => '/EmergencyPrescription', 'endpoint' => 'prescriptions/list.php', 'probe' => 'prescriptions/list.php', 'public' => false, 'tables' => ['prescriptions', 'prescription_medications', 'patients']],
    ['id' => 'patient-records', 'name' => 'Patient records', 'route' => '/Patients', 'endpoint' => 'patients/list.php', 'probe' => 'patients/list.php', 'public' => false, 'tables' => ['patients', 'patient_consultants', 'patient_medical_history']],
    ['id' => 'doctor-profiles', 'name' => 'Doctor profile management', 'route' => '/Admin/DoctorProfiles', 'endpoint' => 'doctor-profiles/admin-list.php', 'probe' => 'doctor-profiles/admin-list.php', 'public' => false, 'tables' => ['doctor_profiles', 'doctor_chambers']],
    ['id' => 'staff', 'name' => 'Staff management', 'route' => '/Admin/Staff', 'endpoint' => 'staff/list.php', 'probe' => 'staff/list.php', 'public' => false, 'tables' => ['users', 'staff_profiles']],
    ['id' => 'reviews', 'name' => 'Reviews and testimonials', 'route' => '/reviews', 'endpoint' => 'testimonials/public_list.php', 'probe' => 'testimonials/public_list.php', 'public' => true, 'query' => ['limit' => 1], 'response' => ['items' => 'array'], 'tables' => ['testimonials']],
    ['id' => 'homepage-content', 'name' => 'Homepage content', 'route' => '/', 'endpoint' => 'frontpage/get.php', 'probe' => 'frontpage/get.php', 'public' => true, 'response' => ['siteConfig' => 'object', 'doctorContentOverrides' => 'object'], 'tables' => ['site_settings']],
    ['id' => 'gallery', 'name' => 'Gallery', 'route' => '/', 'endpoint' => 'clinic-gallery/public-list.php', 'probe' => 'clinic-gallery/public-list.php', 'public' => true, 'query' => ['limit' => 1], 'response' => ['images' => 'array', 'categories' => 'array'], 'tables' => ['clinic_gallery_images', 'clinic_gallery_categories']],
    ['id' => 'announcements', 'name' => 'Announcement management', 'route' => '/Admin/Announcements', 'endpoint' => 'announcements/admin-list.php', 'probe' => 'announcements/admin-list.php', 'public' => false, 'tables' => ['homepage_announcements']],
    ['id' => 'public-announcements', 'name' => 'Public announcements', 'route' => '/', 'endpoint' => 'announcements/public.php', 'probe' => 'announcements/public.php', 'public' => true, 'response' => ['announcements' => 'array'], 'tables' => ['homepage_announcements']],
    ['id' => 'navigation', 'name' => 'Navigation management', 'route' => '/Admin/Navigation', 'endpoint' => 'navigation/admin-list.php', 'probe' => 'navigation/admin-list.php', 'public' => false, 'tables' => ['app_navigation_sections', 'app_navigation_items']],
    ['id' => 'public-navigation', 'name' => 'Public navigation', 'route' => '/', 'endpoint' => 'public-navigation/list.php', 'probe' => 'public-navigation/list.php', 'public' => true, 'response' => ['items' => 'array'], 'tables' => ['public_navigation_items']],
    ['id' => 'website-settings', 'name' => 'Website settings', 'route' => '/Admin/Settings', 'endpoint' => 'settings/list.php', 'probe' => 'settings/list.php', 'public' => false, 'tables' => ['site_settings']],
    ['id' => 'audit-logs', 'name' => 'Audit logs', 'route' => '/Admin/Audit', 'endpoint' => 'audit/list.php', 'probe' => 'audit/list.php', 'public' => false, 'tables' => ['audit_logs']],
    ['id' => 'notifications', 'name' => 'Notifications', 'route' => '/Dashboard', 'endpoint' => 'notifications/list.php', 'probe' => 'notifications/list.php', 'public' => false, 'tables' => ['notifications']],
];

const SUPER_ADMIN_HEALTH_REQUIRED_COLUMNS = [
    'users' => ['id', 'role', 'is_active', 'approval_status'],
    'patients' => ['id', 'full_name', 'status'],
    'appointments' => ['id', 'patient_id', 'appointment_date', 'status'],
    'admissions' => ['id', 'patient_id', 'status'],
    'beds' => ['id', 'status', 'current_patient_id'],
    'prescriptions' => ['id', 'patient_id', 'prescription_date', 'status'],
    'prescription_medications' => ['id', 'prescription_id', 'name'],
    'patient_login' => ['id', 'patient_id', 'status'],
    'vital_signs' => ['id', 'patient_id', 'recorded_at'],
    'payments' => ['id', 'patient_id', 'amount', 'payment_date', 'status'],
    'invoices' => ['id', 'patient_id', 'invoice_date', 'total', 'status'],
    'financial_refunds' => ['id', 'invoice_id', 'refund_amount', 'status'],
    'payment_allocations' => ['id', 'payment_id', 'invoice_id', 'allocated_amount'],
    'appointment_status_history' => ['id', 'appointment_id', 'new_status'],
    'patient_consultants' => ['id', 'patient_id', 'consultant_id', 'is_active'],
    'patient_medical_history' => ['id', 'patient_id', 'category'],
    'doctor_profiles' => ['id', 'user_id', 'slug', 'status'],
    'doctor_chambers' => ['id', 'doctor_profile_id', 'is_active'],
    'staff_profiles' => ['id', 'user_id', 'employment_status'],
    'testimonials' => ['id', 'status', 'is_published'],
    'site_settings' => ['setting_key', 'setting_value', 'setting_group'],
    'clinic_gallery_images' => ['id', 'category_id', 'image_path', 'is_published'],
    'clinic_gallery_categories' => ['id', 'name', 'is_active'],
    'homepage_announcements' => ['id', 'status', 'is_published'],
    'app_navigation_sections' => ['id', 'section_key', 'is_active'],
    'app_navigation_items' => ['id', 'section_id', 'route_path', 'required_permission', 'is_active'],
    'public_navigation_items' => ['id', 'destination_type', 'is_active'],
    'audit_logs' => ['id', 'user_id', 'action', 'entity_type', 'created_at'],
    'notifications' => ['id', 'user_id', 'type', 'is_read', 'created_at'],
];

final class SuperAdminAlreadyInstalled extends RuntimeException
{
}

final class SuperAdminSchemaNotReady extends RuntimeException
{
}

function initialSuperAdminPasswordError(string $password, string $confirmation): ?string
{
    if (!hash_equals($password, $confirmation)) {
        return 'The password and confirmation do not match.';
    }

    $characterCount = preg_match_all('/./us', $password);
    if ($characterCount === false) {
        return 'Use a valid UTF-8 password.';
    }
    if ($characterCount < 12) {
        return 'Use a password with at least 12 characters.';
    }

    $probeHash = password_hash('password-algorithm-check', PASSWORD_DEFAULT);
    if (!is_string($probeHash)) {
        return 'The server password-hashing service is unavailable.';
    }
    if ((password_get_info($probeHash)['algoName'] ?? '') === 'bcrypt' && strlen($password) > 72) {
        return 'This server supports passwords up to 72 bytes. Choose a shorter password.';
    }

    return null;
}

function generateInitialSuperAdminUsername(callable $isUsernameTaken): string
{
    for ($sequence = 1; $sequence <= 999999; $sequence++) {
        $username = 'superadmin_' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        if (!$isUsernameTaken($username)) {
            return $username;
        }
    }

    throw new RuntimeException('No generated Super Admin username is available.');
}

function initialSuperAdminEmailIdentity(string $username, bool $emailRequired): ?string
{
    return $emailRequired ? $username . '@accounts.invalid' : null;
}

function hasUniqueSingleColumnIndex(PDO $db, string $tableName, string $columnName): bool
{
    $query = $db->prepare(
        'SELECT COUNT(*)
         FROM (
             SELECT INDEX_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name
             GROUP BY INDEX_NAME, NON_UNIQUE
             HAVING NON_UNIQUE = 0
                AND COUNT(*) = 1
                AND MAX(COLUMN_NAME = :column_name) = 1
         ) AS unique_indexes'
    );
    $query->execute([
        ':table_name' => $tableName,
        ':column_name' => $columnName,
    ]);
    return (int) $query->fetchColumn() > 0;
}

/**
 * Check the required schema and installed state without exposing DB errors.
 *
 * @return array{ready:bool,missing:list<string>,installed:bool}
 */
function inspectInitialSuperAdminSetup(PDO $db): array
{
    $missing = [];
    $schemaColumns = [];
    $columnQuery = $db->prepare(
        'SELECT COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
    );

    foreach (SUPER_ADMIN_REQUIRED_SCHEMA as $table => $requiredColumns) {
        $columnQuery->execute([':table_name' => $table]);
        $presentColumns = array_fill_keys(
            array_map('strval', $columnQuery->fetchAll(PDO::FETCH_COLUMN) ?: []),
            true
        );
        $schemaColumns[$table] = $presentColumns;
        if ($presentColumns === []) {
            $missing[] = $table;
            continue;
        }

        foreach ($requiredColumns as $column) {
            if (!isset($presentColumns[$column])) {
                $missing[] = $table . '.' . $column;
            }
        }
    }

    $installed = false;
    if (isset(
        $schemaColumns['admin_account_roles']['account_type'],
        $schemaColumns['admin_account_roles']['role_id'],
        $schemaColumns['admin_roles']['id'],
        $schemaColumns['admin_roles']['slug']
    )) {
        $existingQuery = $db->prepare(
            'SELECT 1
             FROM admin_account_roles ar
             JOIN admin_roles r ON r.id = ar.role_id
             WHERE ar.account_type = :account_type AND r.slug = :role
             LIMIT 1'
        );
        $existingQuery->execute([
            ':account_type' => 'admin_account',
            ':role' => 'super_admin',
        ]);
        $installed = (bool) $existingQuery->fetchColumn();
    }
    if (isset(
        $schemaColumns['super_admin_bootstrap_lock']['id'],
        $schemaColumns['super_admin_bootstrap_lock']['account_id']
    )) {
        $lockQuery = $db->query(
            'SELECT account_id FROM super_admin_bootstrap_lock WHERE id = 1'
        );
        $lockedAccountId = $lockQuery->fetchColumn();
        $installed = $installed || ($lockedAccountId !== false
            && $lockedAccountId !== null
            && (int) $lockedAccountId > 0);
    }

    if ($missing !== []) {
        return ['ready' => false, 'missing' => $missing, 'installed' => $installed];
    }

    if (!hasUniqueSingleColumnIndex($db, 'admin_accounts', 'username')) {
        $missing[] = 'unique admin_accounts.username index';
    }
    if (!hasUniqueSingleColumnIndex($db, 'admin_roles', 'slug')) {
        $missing[] = 'unique admin_roles.slug index';
    }
    if (!hasUniqueSingleColumnIndex($db, 'admin_permissions', 'key_name')) {
        $missing[] = 'unique admin_permissions.key_name index';
    }
    if (!hasUniqueSingleColumnIndex($db, 'super_admin_bootstrap_lock', 'id')) {
        $missing[] = 'unique super_admin_bootstrap_lock.id index';
    }

    $lockNullabilityQuery = $db->query(
        'SELECT IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = \'super_admin_bootstrap_lock\'
           AND COLUMN_NAME = \'account_id\''
    );
    if (strtoupper((string) $lockNullabilityQuery->fetchColumn()) !== 'YES') {
        $missing[] = 'nullable super_admin_bootstrap_lock.account_id';
    }
    if ($missing !== []) {
        return ['ready' => false, 'missing' => $missing, 'installed' => $installed];
    }

    $roleQuery = $db->prepare(
        'SELECT id FROM admin_roles WHERE slug = :slug AND is_active = 1 LIMIT 1'
    );
    $roleQuery->execute([':slug' => 'super_admin']);
    $roleId = (int) $roleQuery->fetchColumn();
    $safeRepairs = [];
    if ($roleId < 1) {
        $anyRoleQuery = $db->prepare('SELECT is_active FROM admin_roles WHERE slug = :slug LIMIT 1');
        $anyRoleQuery->execute([':slug' => 'super_admin']);
        $existingRoleActive = $anyRoleQuery->fetchColumn();
        if ($existingRoleActive === false) {
            $safeRepairs[] = 'seed the canonical super_admin role';
        } else {
            $missing[] = 'active super_admin role';
        }
    }

    $permissionPlaceholders = [];
    $permissionParams = [];
    foreach (SUPER_ADMIN_REQUIRED_PERMISSIONS as $index => $permission) {
        $placeholder = ':permission_' . $index;
        $permissionPlaceholders[] = $placeholder;
        $permissionParams[$placeholder] = $permission;
    }
    $permissionQuery = $db->prepare(
        'SELECT key_name
         FROM admin_permissions
         WHERE is_active = 1 AND key_name IN (' . implode(',', $permissionPlaceholders) . ')'
    );
    $permissionQuery->execute($permissionParams);
    $activePermissions = array_fill_keys(
        array_map('strval', $permissionQuery->fetchAll(PDO::FETCH_COLUMN) ?: []),
        true
    );
    foreach (SUPER_ADMIN_REQUIRED_PERMISSIONS as $permission) {
        if (!isset($activePermissions[$permission])) {
            $missing[] = 'permission ' . $permission;
        }
    }

    if ($missing !== []) {
        return ['ready' => false, 'missing' => $missing, 'installed' => $installed];
    }

    return [
        'ready' => true,
        'missing' => [],
        'installed' => $installed,
        'safe_repairs' => $safeRepairs,
    ];
}

function initialSuperAdminHealthCheck(PDO $db, string $publicRoot, array $setupStatus): array
{
    $checks = [];
    $addCheck = static function (
        string $id,
        string $name,
        string $description,
        string $status,
        string $result,
        string $affectedFile,
        string $suggestedRepair,
        bool $blocksInstall
    ) use (&$checks): void {
        $checks[] = [
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'status' => $status,
            'result' => $result,
            'affected_file' => $affectedFile,
            'suggested_repair' => $suggestedRepair,
            'blocks_install' => $blocksInstall,
        ];
    };

    $phpReady = PHP_VERSION_ID >= 80100
        && extension_loaded('pdo_mysql')
        && extension_loaded('openssl')
        && function_exists('password_hash')
        && function_exists('random_bytes');
    $addCheck(
        'php-runtime',
        'PHP runtime',
        'Checks required PHP version and database, cryptography, and password APIs.',
        $phpReady ? 'passed' : 'failed',
        $phpReady ? 'Required PHP runtime capabilities are available.' : 'PHP 8.1+, PDO MySQL, OpenSSL, password hashing, and secure random generation are required.',
        'public_html/config.php',
        'Enable the required PHP version and extensions in cPanel.',
        true
    );

    $jwtReady = defined('JWT_SECRET')
        && is_string(JWT_SECRET)
        && strlen(JWT_SECRET) >= 32
        && function_exists('hash_hmac')
        && is_string(hash_hmac('sha256', 'installation-health-check', JWT_SECRET));
    $addCheck(
        'authentication-configuration',
        'Authentication configuration',
        'Checks the configured signing secret and exercises the HMAC function without displaying secret values.',
        $jwtReady ? 'passed' : 'failed',
        $jwtReady ? 'The signing secret is present and the HMAC function is available; administrator login is verified separately after setup.' : 'JWT_SECRET must contain at least 32 bytes and the required signing functions must work.',
        'public_html/config.php',
        'Configure a unique, random JWT_SECRET of at least 32 bytes outside the public web root.',
        true
    );

    $appUrl = defined('APP_URL') ? (string) APP_URL : '';
    $apiUrl = defined('API_URL') ? (string) API_URL : '';
    $appParts = parse_url($appUrl);
    $apiParts = parse_url($apiUrl);
    $requestParts = parse_url('https://' . (string) ($_SERVER['HTTP_HOST'] ?? ''));
    $appHost = strtolower((string) ($appParts['host'] ?? ''));
    $apiHost = strtolower((string) ($apiParts['host'] ?? ''));
    $requestHost = strtolower((string) ($requestParts['host'] ?? ''));
    $appPort = (int) ($appParts['port'] ?? 443);
    $apiPort = (int) ($apiParts['port'] ?? 443);
    $requestPort = (int) ($requestParts['port'] ?? 443);
    $appPath = rtrim((string) ($appParts['path'] ?? ''), '/');
    $safeApiUrl = null;
    $apiReady = ($appParts['scheme'] ?? '') === 'https'
        && $appHost !== ''
        && $requestHost !== ''
        && hash_equals($appHost, $requestHost)
        && $appPort === $requestPort
        && $appPath === ''
        && !isset($appParts['user'])
        && !isset($appParts['pass'])
        && !isset($appParts['query'])
        && !isset($appParts['fragment'])
        && ($apiParts['scheme'] ?? '') === 'https'
        && $apiHost === $appHost
        && $apiPort === $appPort
        && rtrim((string) ($apiParts['path'] ?? ''), '/') === '/api'
        && !isset($apiParts['user'])
        && !isset($apiParts['pass'])
        && !isset($apiParts['query'])
        && !isset($apiParts['fragment']);
    if ($apiReady) {
        $safeApiUrl = 'https://' . $apiHost . ($apiPort === 443 ? '' : ':' . $apiPort) . '/api';
    }
    $addCheck(
        'production-url',
        'Production URL and API routing',
        'Compares the configured HTTPS application/API origins with the host serving this protected installer.',
        $apiReady ? 'passed' : 'failed',
        $apiReady ? 'The configured HTTPS application and API origins match this host.' : 'APP_URL/API_URL must use HTTPS, point to this host, and route API_URL to /api.',
        'public_html/config.php; source_build/dr.armankabir-main/src/frontend/src/lib/apiClient.ts',
        'Correct APP_URL in protected configuration and rebuild the frontend if its API base path changes.',
        true
    );

    $databaseReady = false;
    try {
        $databaseReady = (int) $db->query('SELECT 1')->fetchColumn() === 1
            && (string) $db->query('SELECT DATABASE()')->fetchColumn() !== '';
    } catch (Throwable $e) {
        error_log('[install:super_admin] Database health query failed: ' . $e->getMessage());
    }
    $addCheck(
        'database-connectivity',
        'MySQL connectivity',
        'Runs read-only database identity and SELECT 1 checks through the application PDO singleton.',
        $databaseReady ? 'passed' : 'failed',
        $databaseReady ? 'The configured database accepted read-only health queries.' : 'The application database connection or read-only query failed.',
        'public_html/api/database.php',
        'Correct the protected DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS settings and database grants.',
        true
    );

    $coreSchemaReady = (bool) ($setupStatus['ready'] ?? false);
    $missingCore = array_values(array_map('strval', $setupStatus['missing'] ?? []));
    $addCheck(
        'administrator-schema',
        'Administrator schema',
        'Checks required tables, columns, unique indexes, active role, and permission definitions.',
        $coreSchemaReady ? 'passed' : 'failed',
        $coreSchemaReady
            ? 'Required administrator objects and permission definitions are present.'
                . (!empty($setupStatus['safe_repairs']) ? ' The missing canonical Super Admin role will be seeded transactionally.' : '')
            : 'Missing or incompatible administrator schema objects: ' . implode(', ', $missingCore),
        'database/initial_schema.sql; public_html/api/auth/004_super_admin_bootstrap.sql',
        'Apply the reviewed initial schema or the required administrator migration; do not import the fresh schema over production data.',
        true
    );

    $relationships = [
        ['admin_sessions', 'admin_id', 'admin_accounts', 'id'],
        ['user_sessions', 'user_id', 'users', 'id'],
        ['patient_sessions', 'patient_login_id', 'patient_login', 'id'],
        ['admin_role_permissions', 'role_id', 'admin_roles', 'id'],
        ['admin_role_permissions', 'permission_id', 'admin_permissions', 'id'],
        ['admin_account_roles', 'role_id', 'admin_roles', 'id'],
        ['super_admin_bootstrap_lock', 'account_id', 'admin_accounts', 'id'],
        ['users', 'suspended_by', 'users', 'id'],
        ['users', 'deactivated_by', 'users', 'id'],
        ['doctor_profiles', 'user_id', 'users', 'id'],
        ['doctor_profiles', 'suspended_by', 'users', 'id'],
        ['patients', 'created_by', 'users', 'id'],
        ['patients', 'archived_by_user_id', 'users', 'id'],
        ['appointments', 'patient_id', 'patients', 'id'],
        ['appointments', 'doctor_id', 'users', 'id'],
        ['appointments', 'doctor_profile_id', 'doctor_profiles', 'id'],
        ['appointments', 'chamber_id', 'doctor_chambers', 'id'],
        ['appointments', 'fee_config_id', 'appointment_fee_config', 'id'],
        ['appointments', 'created_by', 'users', 'id'],
        ['appointment_status_history', 'appointment_id', 'appointments', 'id'],
        ['appointment_status_history', 'changed_by', 'users', 'id'],
        ['admissions', 'patient_id', 'patients', 'id'],
        ['admissions', 'admitting_doctor', 'users', 'id'],
        ['admissions', 'responsible_doctor_profile_id', 'doctor_profiles', 'id'],
        ['admissions', 'created_by', 'users', 'id'],
        ['prescriptions', 'patient_id', 'patients', 'id'],
        ['prescriptions', 'appointment_id', 'appointments', 'id'],
        ['prescriptions', 'admission_id', 'admissions', 'id'],
        ['prescriptions', 'prescribing_doctor_profile_id', 'doctor_profiles', 'id'],
        ['prescription_medications', 'prescription_id', 'prescriptions', 'id'],
        ['patient_login', 'patient_id', 'patients', 'id'],
        ['patient_consultants', 'patient_id', 'patients', 'id'],
        ['patient_consultants', 'consultant_id', 'users', 'id'],
        ['patient_medical_history', 'patient_id', 'patients', 'id'],
        ['doctor_chambers', 'doctor_profile_id', 'doctor_profiles', 'id'],
        ['clinic_gallery_images', 'category_id', 'clinic_gallery_categories', 'id'],
        ['app_navigation_items', 'section_id', 'app_navigation_sections', 'id'],
        ['audit_logs', 'user_id', 'users', 'id'],
        ['audit_logs', 'patient_id', 'patients', 'id'],
        ['notifications', 'user_id', 'users', 'id'],
        ['notifications', 'patient_id', 'patients', 'id'],
        ['invoices', 'patient_id', 'patients', 'id'],
        ['payments', 'patient_id', 'patients', 'id'],
        ['vital_signs', 'patient_id', 'patients', 'id'],
    ];
    $missingRelationships = [];
    $relationshipQuery = $db->prepare(
        'SELECT COUNT(*)
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name
           AND REFERENCED_TABLE_NAME = :referenced_table
           AND REFERENCED_COLUMN_NAME = :referenced_column'
    );
    foreach ($relationships as [$table, $column, $referencedTable, $referencedColumn]) {
        $relationshipQuery->execute([
            ':table_name' => $table,
            ':column_name' => $column,
            ':referenced_table' => $referencedTable,
            ':referenced_column' => $referencedColumn,
        ]);
        if ((int) $relationshipQuery->fetchColumn() < 1) {
            $missingRelationships[] = $table . '.' . $column . ' -> ' . $referencedTable . '.' . $referencedColumn;
        }
    }
    $addCheck(
        'administrator-relationships',
        'Application foreign-key relationships',
        'Verifies the expected authentication, RBAC, patient-care, finance, content, and notification foreign keys in information_schema.',
        $missingRelationships === [] ? 'passed' : 'failed',
        $missingRelationships === [] ? 'All required application foreign keys are present.' : 'Missing relationships: ' . implode(', ', $missingRelationships),
        'database/initial_schema.sql; public_html/api/auth/004_super_admin_bootstrap.sql',
        'Apply the reviewed owning-module schema migration after checking existing data for orphaned references.',
        true
    );

    $roleMappingStatus = 'passed';
    $roleMappingResult = 'The Super Admin role already has all required permission mappings.';
    $roleMappingBlocks = false;
    $roleQuery = $db->prepare('SELECT id FROM admin_roles WHERE slug = :slug AND is_active = 1 LIMIT 1');
    $roleQuery->execute([':slug' => 'super_admin']);
    $healthRoleId = (int) $roleQuery->fetchColumn();
    if ($healthRoleId < 1) {
        $roleMappingStatus = 'warning';
        $roleMappingResult = 'The canonical Super Admin role is missing and will be safely inserted in the account-creation transaction.';
    } else {
        $mappingQuery = $db->prepare(
            'SELECT p.key_name
             FROM admin_role_permissions rp
             JOIN admin_permissions p ON p.id = rp.permission_id AND p.is_active = 1
             WHERE rp.role_id = :role_id'
        );
        $mappingQuery->execute([':role_id' => $healthRoleId]);
        $existingMappings = array_fill_keys(
            array_map('strval', $mappingQuery->fetchAll(PDO::FETCH_COLUMN) ?: []),
            true
        );
        $missingMappings = array_values(array_filter(
            SUPER_ADMIN_REQUIRED_PERMISSIONS,
            static fn(string $permission): bool => !isset($existingMappings[$permission])
        ));
        if ($missingMappings !== []) {
            $roleMappingStatus = 'warning';
            $roleMappingResult = count($missingMappings)
                . ' required permission mapping(s) will be inserted atomically during account creation.';
        }
    }
    $addCheck(
        'super-admin-permissions',
        'Super Admin role and permissions',
        'Verifies the canonical role and required permission records; safe missing role/grant metadata is repaired inside the provisioning transaction.',
        $roleMappingStatus,
        $roleMappingResult,
        'public_html/api/auth/super_admin_bootstrap_service.php; public_html/api/auth/002_central_rbac.sql',
        'No manual repair required for the canonical role or grants; inactive role records or missing permission definitions require the reviewed RBAC migration.',
        $roleMappingBlocks
    );

    $lockRow = $db->query(
        'SELECT account_id FROM super_admin_bootstrap_lock WHERE id = 1'
    )->fetchColumn();
    $lockRowPresent = $lockRow !== false;
    $addCheck(
        'installation-lock-metadata',
        'Installation lock metadata',
        'Checks the single-use installation lock row without changing it.',
        $lockRowPresent ? 'passed' : 'warning',
        $lockRowPresent
            ? 'The installation lock row exists and is available for first-run setup.'
            : 'The lock row is absent and will be inserted within the account-creation transaction.',
        'database/initial_schema.sql; public_html/api/auth/super_admin_bootstrap_service.php',
        'No manual repair required; the first-run transaction inserts the single-use lock row.',
        false
    );

    $frontendEntry = null;
    $frontendAssetsReady = false;
    $indexPath = $publicRoot . '/index.html';
    $indexContents = is_file($indexPath) ? file_get_contents($indexPath) : false;
    $assetPaths = [];
    if (is_string($indexContents)) {
        preg_match_all('/(?:src|href)="(\/assets\/[^"]+)"/', $indexContents, $matches);
        foreach ($matches[1] ?? [] as $assetPath) {
            $assetPaths[] = $assetPath;
            if (str_ends_with($assetPath, '.js')) {
                $frontendEntry = $publicRoot . $assetPath;
            }
        }
    }
    $frontendAssetsReady = $assetPaths !== [] && $frontendEntry !== null;
    foreach ($assetPaths as $assetPath) {
        $resolvedAsset = realpath($publicRoot . $assetPath);
        if ($resolvedAsset === false || !str_starts_with($resolvedAsset, realpath($publicRoot) . DIRECTORY_SEPARATOR)) {
            $frontendAssetsReady = false;
            break;
        }
    }
    $addCheck(
        'frontend-assets',
        'Frontend assets',
        'Reads the deployed index and verifies referenced JavaScript/CSS assets exist under public_html.',
        $frontendAssetsReady ? 'passed' : 'failed',
        $frontendAssetsReady ? 'The deployed entry point references existing local assets; browser HTTP access is checked separately.' : 'The deployed index is missing or references a missing/unsafe asset path.',
        'public_html/index.html',
        'Run the frontend production build and deploy its index and referenced assets together.',
        true
    );

    $routeBundle = $frontendEntry !== null && is_file($frontendEntry)
        ? file_get_contents($frontendEntry)
        : false;
    $tableQuery = $db->prepare(
        'SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
    );
    $moduleColumnQuery = $db->prepare(
        'SELECT COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
    );
    $moduleColumnsByTable = [];
    $modules = [];
    foreach (SUPER_ADMIN_HEALTH_MODULES as $module) {
        $routeNeedle = $module['route'] === '/' ? 'path: "/"' : $module['route'];
        $routeExists = is_string($routeBundle) && str_contains($routeBundle, $routeNeedle);
        $endpointPath = $publicRoot . '/api/' . $module['endpoint'];
        $probePath = $publicRoot . '/api/' . $module['probe'];
        $endpointExists = is_file($endpointPath) && is_file($probePath);
        $missingTables = [];
        foreach ($module['tables'] as $table) {
            $tableQuery->execute([':table_name' => $table]);
            if ((int) $tableQuery->fetchColumn() < 1) {
                $missingTables[] = $table;
                continue;
            }
            if (!isset($moduleColumnsByTable[$table])) {
                $moduleColumnQuery->execute([':table_name' => $table]);
                $moduleColumnsByTable[$table] = array_fill_keys(
                    array_map('strval', $moduleColumnQuery->fetchAll(PDO::FETCH_COLUMN) ?: []),
                    true
                );
            }
        }
        $missingColumns = [];
        foreach ($module['tables'] as $table) {
            foreach (SUPER_ADMIN_HEALTH_REQUIRED_COLUMNS[$table] ?? [] as $column) {
                if (!isset($moduleColumnsByTable[$table][$column])) {
                    $missingColumns[] = $table . '.' . $column;
                }
            }
        }
        $staticReady = $routeExists && $endpointExists && $missingTables === [] && $missingColumns === [];
        $modules[] = $module + [
            'description' => 'Validates the deployed frontend route, API controller/service entrypoint, and required database objects; the safe browser probe is read-only.',
            'affected_file' => 'source_build/dr.armankabir-main/src/frontend/src/App.tsx; public_html/api/' . $module['endpoint'] . '; database/initial_schema.sql',
            'suggested_repair' => 'Restore the missing route or endpoint and apply the reviewed module schema migration; then rebuild and rerun checks.',
            'route_exists' => $routeExists,
            'endpoint_exists' => $endpointExists,
            'missing_tables' => $missingTables,
            'missing_columns' => $missingColumns,
            'static_ready' => $staticReady,
            'status' => $staticReady ? 'warning' : 'failed',
            'result' => $staticReady
                ? 'Route, endpoint file, and required tables are present. The browser will probe this GET endpoint; protected data operations cannot be run anonymously.'
                : 'Missing ' . implode(', ', array_filter([
                    $routeExists ? '' : 'frontend route ' . $module['route'],
                    $endpointExists ? '' : 'API endpoint ' . $module['endpoint'],
                    $missingTables === [] ? '' : 'tables ' . implode(', ', $missingTables),
                    $missingColumns === [] ? '' : 'columns ' . implode(', ', $missingColumns),
                ])),
            'blocks_install' => !$staticReady,
        ];
    }
    $failedModules = array_values(array_filter($modules, static fn(array $module): bool => !$module['static_ready']));
    $addCheck(
        'application-module-map',
        'Application module wiring',
        'Cross-checks real deployed frontend routes, API endpoint files, and each module’s database tables for the requested modules.',
        $failedModules === [] ? 'warning' : 'failed',
        $failedModules === []
            ? 'All mapped routes, endpoints, and tables are present; module GET probes are running in the browser. Authenticated data operations remain unverified before account creation.'
            : 'One or more modules are missing route, endpoint, or database objects: ' . implode(', ', array_column($failedModules, 'name')),
        'source_build/dr.armankabir-main/src/frontend/src/App.tsx; public_html/api; database/initial_schema.sql',
        'Repair the specific missing route/API/schema item shown in the module report, then rebuild or apply the reviewed module migration.',
        $failedModules !== []
    );

    $migrationState = 'warning';
    $migrationResult = 'No central DDL migration history is available; current required schema objects are validated directly. Module-specific authenticated operations are not run before account creation.';
    $migrationBlocksInstall = false;
    $migrationTableQuery = $db->query(
        'SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'schema_migrations\''
    );
    if ((int) $migrationTableQuery->fetchColumn() > 0) {
        $migrationColumns = $db->query(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'schema_migrations\''
        )->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('status', $migrationColumns, true)) {
            $incomplete = (int) $db->query(
                "SELECT COUNT(*) FROM schema_migrations
                 WHERE status IS NULL
                    OR LOWER(status) NOT IN ('applied','success','completed')"
            )->fetchColumn();
            if ($incomplete > 0) {
                $migrationState = 'failed';
                $migrationResult = $incomplete . ' recorded migration(s) are not complete.';
                $migrationBlocksInstall = true;
            } else {
                $migrationResult = 'No recorded migration is pending or failed. This ledger tracks legacy data-import steps, not all module DDL; required schema effects are checked directly.';
            }
        }
    }
    $addCheck(
        'migration-state',
        'Migration state',
        'Checks known migration failures. The legacy schema_migrations ledger does not track every module DDL migration.',
        $migrationState,
        $migrationResult,
        'public_html/api/migrate.php; database/initial_schema.sql',
        'Resolve recorded failed/pending migrations with the owning module migration; do not replay arbitrary SQL against production.',
        $migrationBlocksInstall
    );

    $storageReady = false;
    $storageResult = 'Upload directory is missing or not writable.';
    $storagePath = defined('UPLOAD_DIR') ? (string) UPLOAD_DIR : '';
    if ($storagePath !== '' && is_dir($storagePath) && is_writable($storagePath)) {
        $probePath = $storagePath . DIRECTORY_SEPARATOR . '.install-health-' . bin2hex(random_bytes(8));
        $probeContents = bin2hex(random_bytes(16));
        $handle = @fopen($probePath, 'x+b');
        if ($handle !== false) {
            $bytesWritten = fwrite($handle, $probeContents);
            $flushSucceeded = fflush($handle);
            fclose($handle);
            $readBack = @file_get_contents($probePath);
            $removed = @unlink($probePath);
            $storageReady = $bytesWritten === strlen($probeContents)
                && $flushSucceeded
                && is_string($readBack)
                && hash_equals($probeContents, $readBack)
                && $removed;
            $storageResult = $storageReady
                ? 'A temporary random probe was written, read, and removed.'
                : 'Upload storage read/write verification or probe cleanup failed.';
            if (!$removed) {
                error_log('[install:super_admin] Could not remove temporary upload storage health probe.');
            }
        } else {
            $storageResult = 'Upload directory exists but a temporary write probe could not be created.';
        }
    }
    $addCheck(
        'upload-storage',
        'Upload and image storage',
        'Uses a random temporary file to verify upload-directory write/read access and cleanup; it does not inspect user files.',
        $storageReady ? 'passed' : 'failed',
        $storageResult,
        'public_html/api/config_loader.php; public_html/uploads',
        'Create the configured upload directory if absent and grant the PHP user least-privilege access (for example, owner rwx and group rx).',
        true
    );

    $mailFrom = trim((string) (getenv('MAIL_FROM_EMAIL')
        ?: configGetValue('MAIL_FROM_EMAIL', defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : '')));
    $mailConfigured = filter_var($mailFrom, FILTER_VALIDATE_EMAIL) !== false
        && function_exists('mail');
    $addCheck(
        'email-configuration',
        'Email delivery configuration',
        'Checks the same HTTPS application URL, valid sender address, and PHP mail transport prerequisites used by password recovery; no message is sent.',
        $mailConfigured ? 'passed' : 'warning',
        $mailConfigured ? 'Password-recovery sender and PHP mail transport prerequisites are present; delivery was not tested.' : 'MAIL_FROM_EMAIL or PHP mail transport is unavailable; password-recovery email is not configured.',
        'public_html/config.php',
        'Configure a valid MAIL_FROM_EMAIL and the server PHP mail transport if password recovery is required.',
        false
    );

    $blockingFailure = false;
    foreach ($checks as $check) {
        if ($check['status'] === 'failed' && $check['blocks_install']) {
            $blockingFailure = true;
            break;
        }
    }
    $ready = (bool) ($setupStatus['ready'] ?? false) && !$blockingFailure;

    return [
        'ready' => $ready,
        'installed' => (bool) ($setupStatus['installed'] ?? false),
        'missing' => $missingCore,
        'checks' => $checks,
        'modules' => $modules,
        'asset_paths' => $assetPaths,
        'api_url' => $safeApiUrl,
    ];
}

function verifyInitialSuperAdminSessionStorage(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
        return [
            'status' => 'failed',
            'result' => 'A protected installation session could not be started.',
        ];
    }

    $sessionId = session_id();
    $key = '__super_admin_health_' . bin2hex(random_bytes(8));
    $expected = bin2hex(random_bytes(16));
    $_SESSION[$key] = $expected;

    if (!session_write_close() || !session_start()) {
        error_log('[install:super_admin] Session storage round-trip failed.');
        return [
            'status' => 'failed',
            'result' => 'PHP session data could not be written and reopened.',
        ];
    }

    $actual = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);
    $reopened = session_id() === $sessionId
        && is_string($actual)
        && hash_equals($expected, $actual);
    if (!$reopened) {
        error_log('[install:super_admin] Session storage round-trip verification failed.');
    }

    return [
        'status' => $reopened ? 'passed' : 'failed',
        'result' => $reopened
            ? 'A temporary random session value was written, reopened, verified, and removed.'
            : 'PHP session storage did not preserve the temporary health-check value.',
    ];
}

/**
 * Create the first Super Admin in one transaction. Never changes an existing account.
 *
 * @return array{username:string}
 */
function provisionInitialSuperAdmin(PDO $db, string $password, string $confirmation): array
{
    $passwordError = initialSuperAdminPasswordError($password, $confirmation);
    if ($passwordError !== null) {
        throw new InvalidArgumentException($passwordError);
    }

    $setupStatus = inspectInitialSuperAdminSetup($db);
    if ($setupStatus['installed']) {
        throw new SuperAdminAlreadyInstalled('Initial Super Admin setup is already complete.');
    }
    if (!$setupStatus['ready']) {
        throw new SuperAdminSchemaNotReady('The required administrator schema is incomplete.');
    }

    $db->beginTransaction();
    try {
        $db->prepare(
            'INSERT IGNORE INTO super_admin_bootstrap_lock (id, account_id) VALUES (1, NULL)'
        )->execute();
        $lockQuery = $db->query(
            'SELECT account_id FROM super_admin_bootstrap_lock WHERE id = 1 FOR UPDATE'
        );
        $lockedAccountId = $lockQuery->fetchColumn();
        if ($lockedAccountId === false) {
            throw new SuperAdminSchemaNotReady('The Super Admin installation lock is unavailable.');
        }
        if ($lockedAccountId !== null && (int) $lockedAccountId > 0) {
            throw new SuperAdminAlreadyInstalled('Initial Super Admin setup is already complete.');
        }

        $existingRoleQuery = $db->prepare(
            'SELECT id FROM admin_roles WHERE slug = :slug LIMIT 1 FOR UPDATE'
        );
        $existingRoleQuery->execute([':slug' => 'super_admin']);
        if (!$existingRoleQuery->fetchColumn()) {
            $db->prepare(
                'INSERT INTO admin_roles (name, slug, description, is_system, is_active)
                 VALUES (\'Super Admin\', \'super_admin\', \'Full protected system administration\', 1, 1)'
            )->execute();
        }

        $roleQuery = $db->prepare(
            'SELECT id FROM admin_roles WHERE slug = :slug AND is_active = 1 LIMIT 1'
        );
        $roleQuery->execute([':slug' => 'super_admin']);
        $roleId = (int) $roleQuery->fetchColumn();
        if ($roleId < 1) {
            throw new SuperAdminSchemaNotReady('The active Super Admin role is unavailable.');
        }

        $existingQuery = $db->prepare(
            'SELECT 1
             FROM admin_account_roles ar
             JOIN admin_roles r ON r.id = ar.role_id
             WHERE ar.account_type = :account_type AND r.slug = :role
             LIMIT 1'
        );
        $existingQuery->execute([
            ':account_type' => 'admin_account',
            ':role' => 'super_admin',
        ]);
        if ($existingQuery->fetchColumn()) {
            throw new SuperAdminAlreadyInstalled('Initial Super Admin setup is already complete.');
        }

        $permissionPlaceholders = [];
        $permissionParams = [];
        foreach (SUPER_ADMIN_REQUIRED_PERMISSIONS as $index => $permission) {
            $placeholder = ':permission_' . $index;
            $permissionPlaceholders[] = $placeholder;
            $permissionParams[$placeholder] = $permission;
        }
        $permissionQuery = $db->prepare(
            'SELECT id, key_name
             FROM admin_permissions
             WHERE is_active = 1 AND key_name IN (' . implode(',', $permissionPlaceholders) . ')'
        );
        $permissionQuery->execute($permissionParams);
        $permissionIds = [];
        foreach ($permissionQuery->fetchAll(PDO::FETCH_ASSOC) ?: [] as $permissionRow) {
            $permissionIds[(string) $permissionRow['key_name']] = (int) $permissionRow['id'];
        }
        if (count($permissionIds) !== count(SUPER_ADMIN_REQUIRED_PERMISSIONS)) {
            throw new SuperAdminSchemaNotReady('Required Super Admin permissions are unavailable.');
        }

        $emailColumnQuery = $db->prepare(
            'SELECT IS_NULLABLE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = \'admin_accounts\'
               AND COLUMN_NAME = \'email\''
        );
        $emailColumnQuery->execute();
        $emailColumn = $emailColumnQuery->fetch(PDO::FETCH_ASSOC);
        $emailRequired = is_array($emailColumn)
            && strtoupper((string) $emailColumn['IS_NULLABLE']) === 'NO';

        $usernameQuery = $db->prepare(
            'SELECT 1 FROM admin_accounts WHERE username = :username LIMIT 1'
        );
        $emailQuery = $emailRequired
            ? $db->prepare('SELECT 1 FROM admin_accounts WHERE email = :email LIMIT 1')
            : null;
        if ($emailRequired && !($emailQuery instanceof PDOStatement)) {
            throw new RuntimeException('Could not verify the required account email identity.');
        }
        $username = generateInitialSuperAdminUsername(
            static function (string $candidate) use ($usernameQuery, $emailQuery, $emailRequired): bool {
                $usernameQuery->execute([':username' => $candidate]);
                if ($usernameQuery->fetchColumn()) {
                    return true;
                }
                if ($emailRequired && $emailQuery instanceof PDOStatement) {
                    $emailQuery->execute([
                        ':email' => initialSuperAdminEmailIdentity($candidate, true),
                    ]);
                    return (bool) $emailQuery->fetchColumn();
                }
                return false;
            }
        );
        $emailIdentity = initialSuperAdminEmailIdentity($username, $emailRequired);

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash) || $passwordHash === '') {
            throw new RuntimeException('The server could not hash the Super Admin password.');
        }

        $accountColumns = [
            'username', 'password_hash', 'display_name', 'is_active', 'approval_status', 'approved_at',
        ];
        $accountValues = [
            ':username', ':password_hash', ':display_name', '1', '\'approved\'', 'NOW()',
        ];
        $accountParams = [
            ':username' => $username,
            ':password_hash' => $passwordHash,
            ':display_name' => 'Super Administrator',
        ];
        if ($emailIdentity !== null) {
            $accountColumns[] = 'email';
            $accountValues[] = ':email';
            $accountParams[':email'] = $emailIdentity;
        }
        $insertAccount = $db->prepare(
            'INSERT INTO admin_accounts (' . implode(', ', $accountColumns) . ')
             VALUES (' . implode(', ', $accountValues) . ')'
        );
        $insertAccount->execute($accountParams);
        $accountId = (int) $db->lastInsertId();
        if ($accountId < 1) {
            throw new RuntimeException('The database did not create a Super Admin account ID.');
        }

        $db->prepare(
            'INSERT INTO admin_account_roles (account_type, account_id, role_id)
             VALUES (\'admin_account\', :account_id, :role_id)'
        )->execute([
            ':account_id' => $accountId,
            ':role_id' => $roleId,
        ]);

        $grantPermission = $db->prepare(
            'INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
             VALUES (:role_id, :permission_id)'
        );
        foreach (SUPER_ADMIN_REQUIRED_PERMISSIONS as $permission) {
            $grantPermission->execute([
                ':role_id' => $roleId,
                ':permission_id' => $permissionIds[$permission],
            ]);
        }

        $db->prepare(
            'UPDATE super_admin_bootstrap_lock SET account_id = :account_id WHERE id = 1'
        )->execute([':account_id' => $accountId]);

        $verify = $db->prepare(
            'SELECT a.username, a.password_hash, a.is_active, a.approval_status, r.slug,
                    (SELECT COUNT(DISTINCT p.key_name)
                     FROM admin_role_permissions rp
                     JOIN admin_permissions p ON p.id = rp.permission_id AND p.is_active = 1
                     WHERE rp.role_id = r.id
                       AND p.key_name IN (' . implode(',', $permissionPlaceholders) . ')) AS permission_count
             FROM admin_accounts a
             JOIN admin_account_roles ar
               ON ar.account_type = \'admin_account\' AND ar.account_id = a.id
             JOIN admin_roles r ON r.id = ar.role_id AND r.is_active = 1
             WHERE a.id = :account_id AND r.slug = \'super_admin\'
             LIMIT 1'
        );
        $verify->execute($permissionParams + [':account_id' => $accountId]);
        $created = $verify->fetch(PDO::FETCH_ASSOC);
        if (!$created
            || $created['username'] !== $username
            || !(bool) $created['is_active']
            || $created['approval_status'] !== 'approved'
            || $created['slug'] !== 'super_admin'
            || (int) $created['permission_count'] !== count(SUPER_ADMIN_REQUIRED_PERMISSIONS)
            || !password_verify($password, (string) $created['password_hash'])) {
            throw new RuntimeException('Super Admin account verification failed.');
        }

        $markerVerify = $db->prepare(
            'SELECT account_id FROM super_admin_bootstrap_lock WHERE id = 1'
        );
        $markerVerify->execute();
        if ((int) $markerVerify->fetchColumn() !== $accountId) {
            throw new RuntimeException('Super Admin installation lock verification failed.');
        }

        logAudit(
            null,
            null,
            'create',
            'admin',
            $accountId,
            null,
            ['event' => 'initial_super_admin_installed', 'username' => $username],
            'super_admin',
            'admin_account',
            $accountId
        );
        $auditVerify = $db->prepare(
            'SELECT COUNT(*) FROM audit_logs
             WHERE action = \'create\' AND entity_type = \'admin\' AND entity_id = :entity_id'
        );
        $auditVerify->execute([':entity_id' => $accountId]);
        if ((int) $auditVerify->fetchColumn() < 1) {
            throw new RuntimeException('Super Admin installation audit verification failed.');
        }

        $db->commit();
        error_log('[install:super_admin] Initial Super Admin created and verified; account_id=' . $accountId);
        return ['username' => $username];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if (!$e instanceof SuperAdminAlreadyInstalled) {
            error_log('[install:super_admin] Bootstrap failed: ' . $e->getMessage());
        }
        throw $e;
    }
}
