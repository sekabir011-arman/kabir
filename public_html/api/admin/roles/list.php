<?php
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/permission_policy.php';
handleCors();
requireMethod('GET');
requireSuperAdmin();
$db=Database::getInstance();
$roles=$db->query("SELECT r.*,COUNT(DISTINCT CONCAT(ar.account_type, ':', ar.account_id)) AS assigned_accounts
 FROM admin_roles r
 LEFT JOIN admin_account_roles ar ON ar.role_id=r.id
 GROUP BY r.id
 ORDER BY r.is_system DESC,r.name ASC")->fetchAll(PDO::FETCH_ASSOC);
foreach($roles as &$role){
    $role['id']=(int)$role['id'];
    $role['assigned_accounts']=(int)$role['assigned_accounts'];
    $role['is_system']=(bool)$role['is_system'];
    $role['is_active']=(bool)$role['is_active'];
}
unset($role);
$permissions=$db->query("SELECT id,key_name,module_name,description FROM admin_permissions WHERE is_active=1 ORDER BY module_name,key_name")->fetchAll(PDO::FETCH_ASSOC);
foreach($permissions as &$permission){
    $permission['id']=(int)$permission['id'];
    $permission['is_editable']=isAdminRolePermissionEditable($permission);
}
unset($permission);
$rolePermissions=$db->query("SELECT rp.role_id,rp.permission_id
 FROM admin_role_permissions rp
 JOIN admin_roles r ON r.id=rp.role_id AND r.is_active=1
 JOIN admin_permissions p ON p.id=rp.permission_id AND p.is_active=1
 ORDER BY rp.role_id,rp.permission_id")->fetchAll(PDO::FETCH_ASSOC);
foreach($rolePermissions as &$mapping){
    $mapping['role_id']=(int)$mapping['role_id'];
    $mapping['permission_id']=(int)$mapping['permission_id'];
}
unset($mapping);
successResponse(['roles'=>$roles,'permissions'=>$permissions,'role_permissions'=>$rolePermissions],'Admin roles retrieved');
