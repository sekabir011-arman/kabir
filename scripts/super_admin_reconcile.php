<?php
declare(strict_types=1);

require_once __DIR__ . '/../public_html/api/bootstrap.php';
require_once __DIR__ . '/../public_html/config.php';
require_once __DIR__ . '/../public_html/api/database.php';

const ADMIN_ROLE_SLUGS = [
    'super_admin',
    'system_admin',
    'admin',
    'administrator',
    'content_admin',
    'appointment_admin',
    'finance_admin',
    'medical_education_admin',
];

$apply = in_array('--apply', $argv, true);
$db = Database::getInstance();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function jsonOut(array $value): void
{
    echo json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

$lockRow = $db->query(
    'SELECT account_id FROM super_admin_bootstrap_lock WHERE id = 1'
)->fetch(PDO::FETCH_ASSOC);
$lockedAccountId = $lockRow && $lockRow['account_id'] !== null
    ? (int) $lockRow['account_id']
    : 0;

$superAccounts = $db->query(
    "SELECT DISTINCT a.id, a.username, a.display_name, a.is_active, a.approval_status
     FROM admin_accounts a
     JOIN admin_account_roles ar
       ON ar.account_type = 'admin_account' AND ar.account_id = a.id
     JOIN admin_roles r ON r.id = ar.role_id
     WHERE r.slug = 'super_admin'
       AND r.is_active = 1
       AND a.is_active = 1
       AND a.approval_status = 'approved'
     ORDER BY a.id"
)->fetchAll(PDO::FETCH_ASSOC);

$superIds = array_map(static fn(array $row): int => (int) $row['id'], $superAccounts);

if ($lockedAccountId < 1) {
    jsonOut([
        'status' => 'blocked',
        'reason' => 'super_admin_bootstrap_lock account_id is missing',
        'action' => 'No account changes were made.',
    ]);
    exit(2);
}

if (count($superAccounts) !== 1 || $superIds[0] !== $lockedAccountId) {
    jsonOut([
        'status' => 'blocked',
        'reason' => 'Super Admin conflict',
        'locked_account_id' => $lockedAccountId,
        'active_super_admin_accounts' => $superAccounts,
        'action' => 'No account changes were made. Resolve the conflict before reconciliation.',
    ]);
    exit(3);
}

$placeholders = implode(',', array_fill(0, count(ADMIN_ROLE_SLUGS), '?'));
$adminAccounts = $db->prepare(
    "SELECT DISTINCT a.id, a.username, a.display_name, a.is_active, a.approval_status
     FROM admin_accounts a
     JOIN admin_account_roles ar
       ON ar.account_type = 'admin_account' AND ar.account_id = a.id
     JOIN admin_roles r ON r.id = ar.role_id
     WHERE r.slug IN ($placeholders)
       AND r.is_active = 1
       AND a.id <> ?
     ORDER BY a.id"
);
$params = array_merge(ADMIN_ROLE_SLUGS, [$lockedAccountId]);
$adminAccounts->execute($params);
$affected = $adminAccounts->fetchAll(PDO::FETCH_ASSOC);

$dependencies = $db->prepare(
    "SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name,
            REFERENCED_TABLE_NAME AS referenced_table,
            REFERENCED_COLUMN_NAME AS referenced_column
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND REFERENCED_TABLE_NAME = 'admin_accounts'
     ORDER BY TABLE_NAME, COLUMN_NAME"
);
$dependencies->execute();
$foreignKeys = $dependencies->fetchAll(PDO::FETCH_ASSOC);

$preview = [
    'status' => 'preview',
    'mode' => $apply ? 'apply' : 'preview',
    'locked_canonical_super_admin' => [
        'id' => $lockedAccountId,
        'accounts' => $superAccounts,
    ],
    'ordinary_administrator_accounts_to_revoke' => $affected,
    'foreign_key_dependencies_on_admin_accounts' => $foreignKeys,
    'change' => [
        'delete' => 'No admin_account rows or audit history will be deleted.',
        'revoke' => 'Administrative role assignments for affected accounts will be removed.',
        'deactivate' => 'Affected accounts will be set inactive and approval_status=deactivated.',
        'sessions' => 'All admin_sessions and central auth_sessions for affected accounts will be revoked.',
    ],
];

if (!$apply) {
    jsonOut($preview);
    echo "Create a verified database backup before running with --apply." . PHP_EOL;
    exit(0);
}

$db->beginTransaction();
try {
    foreach ($affected as $account) {
        $accountId = (int) $account['id'];

        $rolePlaceholders = implode(
            ',',
            array_map(static fn(int $index): string => ':role_' . $index, array_keys(ADMIN_ROLE_SLUGS))
        );
        $deleteRoles = $db->prepare(
            "DELETE ar FROM admin_account_roles ar
             JOIN admin_roles r ON r.id = ar.role_id
             WHERE ar.account_type = 'admin_account'
               AND ar.account_id = :account_id
               AND r.slug IN (" . $rolePlaceholders . ')'
        );
        $roleParams = [':account_id' => $accountId];
        foreach (ADMIN_ROLE_SLUGS as $index => $slug) {
            $roleParams[':role_' . $index] = $slug;
        }
        $deleteRoles->execute($roleParams);

        $db->prepare(
            "UPDATE admin_accounts
             SET is_active = 0,
                 approval_status = 'deactivated',
                 deactivated_at = NOW()
             WHERE id = :account_id"
        )->execute([':account_id' => $accountId]);

        $db->prepare(
            'DELETE FROM admin_sessions WHERE admin_id = :account_id'
        )->execute([':account_id' => $accountId]);

        $db->prepare(
            "UPDATE auth_sessions
             SET revoked_at = NOW()
             WHERE account_type = 'admin_content'
               AND account_id = :account_id
               AND revoked_at IS NULL"
        )->execute([':account_id' => $accountId]);
    }

    $db->commit();
    $preview['status'] = 'applied';
    jsonOut($preview);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    jsonOut([
        'status' => 'error',
        'reason' => 'The reconciliation transaction failed.',
        'error' => $e->getMessage(),
    ]);
    exit(1);
}
