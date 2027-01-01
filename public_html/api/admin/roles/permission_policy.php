<?php

function adminRoleEditablePermissionModules(): array {
    return ['Website', 'Staff', 'Classroom'];
}

function isAdminRolePermissionEditable(array $permission): bool {
    return in_array(
        (string) ($permission['module_name'] ?? ''),
        adminRoleEditablePermissionModules(),
        true
    );
}
