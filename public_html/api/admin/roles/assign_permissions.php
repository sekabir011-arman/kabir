<?php
require_once __DIR__ . '/../../../auth/middleware.php';
require_once __DIR__ . '/permission_policy.php';
handleCors();
requireMethod('POST');
$admin=requireSuperAdmin();
requireCsrfToken();
$input=getJsonInput();$roleId=(int)($input['role_id']??0);$permissionIds=$input['permission_ids']??[];
if($roleId<1||!is_array($permissionIds))errorResponse('Role and permission IDs are required.',422);
if(!hasPermission($admin,'manage_permissions'))errorResponse('You do not have permission to manage permissions.',403);
try{$db=Database::getInstance();
$normalizedIds=[];
foreach($permissionIds as $permissionId){
    if(!is_int($permissionId)&&!(is_string($permissionId)&&ctype_digit($permissionId)))errorResponse('Permission IDs must be positive integers.',422);
    $permissionId=(int)$permissionId;
    if($permissionId<1)errorResponse('Permission IDs must be positive integers.',422);
    $normalizedIds[]=$permissionId;
}
$normalizedIds=array_values(array_unique($normalizedIds));
$role=$db->prepare('SELECT is_system,slug,is_active FROM admin_roles WHERE id=:id');$role->execute([':id'=>$roleId]);$roleRow=$role->fetch(PDO::FETCH_ASSOC);if(!$roleRow)errorResponse('Role not found.',404);
if(($roleRow['slug']??'')==='super_admin')errorResponse('The Super Admin role is protected.',409);
if(!(bool)$roleRow['is_active'])errorResponse('Inactive roles cannot be modified.',409);
$oldStmt=$db->prepare('SELECT permission_id FROM admin_role_permissions WHERE role_id=:role ORDER BY permission_id');
$oldStmt->execute([':role'=>$roleId]);
$oldIds=array_map('intval',$oldStmt->fetchAll(PDO::FETCH_COLUMN));
if($normalizedIds){
    $placeholders=implode(',',array_fill(0,count($normalizedIds),'?'));
    $modules=adminRoleEditablePermissionModules();
    $modulePlaceholders=implode(',',array_fill(0,count($modules),'?'));
    $valid=$db->prepare("SELECT COUNT(*) FROM admin_permissions WHERE is_active=1 AND module_name IN ($modulePlaceholders) AND id IN ($placeholders)");
    $valid->execute(array_merge($modules,$normalizedIds));
    if((int)$valid->fetchColumn()!==count($normalizedIds))errorResponse('One or more permissions are unavailable or restricted.',422);
}
$db->beginTransaction();
$modules=adminRoleEditablePermissionModules();
$modulePlaceholders=implode(',',array_fill(0,count($modules),'?'));
$delete=$db->prepare("DELETE rp FROM admin_role_permissions rp
 JOIN admin_permissions p ON p.id=rp.permission_id
 WHERE rp.role_id=? AND p.module_name IN ($modulePlaceholders)");
$delete->execute(array_merge([$roleId],$modules));
$insert=$db->prepare('INSERT INTO admin_role_permissions(role_id,permission_id) VALUES(:role,:permission)');
foreach($normalizedIds as$permissionId)$insert->execute([':role'=>$roleId,':permission'=>$permissionId]);
logAudit((int)$admin['id'],null,'assign_role_permissions','admin_role',$roleId,['permission_ids'=>$oldIds],['permission_ids'=>$normalizedIds]);
$db->commit();successResponse(['role_id'=>$roleId,'permission_ids'=>$normalizedIds],'Role permissions updated');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Role permission assignment failed: '.$e->getMessage());errorResponse('Could not update role permissions.',500);}
