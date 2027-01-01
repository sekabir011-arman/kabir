<?php
require_once __DIR__ . '/../admin/roles/permission_policy.php';

function assertEditablePermission(bool $expected, array $permission, string $label): void {
    if (isAdminRolePermissionEditable($permission) !== $expected) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
}

assertEditablePermission(true, ['module_name' => 'Website'], 'Website permissions can be managed.');
assertEditablePermission(true, ['module_name' => 'Staff'], 'Staff permissions can be managed.');
assertEditablePermission(true, ['module_name' => 'Classroom'], 'Classroom permissions can be managed.');
assertEditablePermission(false, ['module_name' => 'System'], 'System permissions are protected.');
assertEditablePermission(false, ['module_name' => 'Patients'], 'Patient permissions are protected.');
assertEditablePermission(false, ['module_name' => 'Clinical'], 'Clinical permissions are protected.');
assertEditablePermission(false, ['module_name' => 'Finance'], 'Finance permissions are protected.');

echo "Admin role permission policy checks passed.\n";
