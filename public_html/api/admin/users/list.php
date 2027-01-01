<?php
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
requireSuperAdmin();
$db=Database::getInstance();

$page=max(1,(int)getParam('page',1));
$limit=min(100,max(1,(int)getParam('limit',24)));
$offset=($page-1)*$limit;
$search=trim((string)getParam('search',''));
$params=[];$where=[];
if($search!==''){$where[]='(a.username LIKE :search OR a.display_name LIKE :search)';$params[':search']='%'.$search.'%';}
$whereSql=$where?implode(' AND ',$where):'1=1';
$count=$db->prepare("SELECT COUNT(*) FROM admin_accounts a WHERE $whereSql");
$count->execute($params);$total=(int)$count->fetchColumn();
$sql="SELECT a.id,a.username,a.display_name,a.is_active,a.last_login_at,a.created_at,
 GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ',') AS roles,
 CASE WHEN MAX(CASE WHEN r.slug='super_admin' AND lock_row.account_id=a.id THEN 1 ELSE 0 END)=1 THEN 1 ELSE 0 END AS is_canonical
 FROM admin_accounts a
 LEFT JOIN admin_account_roles ar ON ar.account_type='admin_account' AND ar.account_id=a.id
 LEFT JOIN admin_roles r ON r.id=ar.role_id AND r.is_active=1
 LEFT JOIN super_admin_bootstrap_lock lock_row ON lock_row.id=1
 WHERE $whereSql
 GROUP BY a.id
 ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset";
$stmt=$db->prepare($sql);foreach($params as$key=>$value)$stmt->bindValue($key,$value);$stmt->bindValue(':limit',$limit,PDO::PARAM_INT);$stmt->bindValue(':offset',$offset,PDO::PARAM_INT);$stmt->execute();
$admins=$stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($admins as&$row){
    $row['id']=(int)$row['id'];
    $row['is_active']=(bool)$row['is_active'];
    $row['is_canonical']=(bool)$row['is_canonical'];
    $row['roles']=$row['roles']===null?[]:explode(',',$row['roles']);
}
unset($row);
paginatedResponse($admins,$total,$page,$limit);
