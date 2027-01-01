<?php
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
requireSuperAdmin();
$db=Database::getInstance();
$page=max(1,(int)getParam('page',1));$limit=min(100,max(1,(int)getParam('limit',24)));$offset=($page-1)*$limit;
$entityTypes=[
    'admin','admin_role','admin_access_request','frontpage','footer_config',
    'footer_social_link','footer_quick_link','footer_opening_hours',
    'doctor_profile','doctor_cv','doctor_cv_pdf','doctor_chamber','doctor_photograph',
    'announcement','homepage_announcement','about_content','clinic_page_content',
    'app_navigation','navigation_item','public_navigation','public_navigation_item',
    'clinic_gallery_image','clinic_gallery_category','testimonial',
    'learning_video','classroom_course','classroom_exam','classroom_class',
    'classroom_lesson','classroom_module','classroom_announcement',
];
$entityType=(string)getParam('entity_type','');
$entityId=(int)getParam('entity_id',0);
if($entityType!==''&&!in_array($entityType,$entityTypes,true))errorResponse('Unsupported administrative activity filter.',422);
$typePlaceholders=[];
$params=[];
foreach($entityTypes as $index=>$value){
    $placeholder=':type_'.$index;
    $typePlaceholders[]=$placeholder;
    $params[$placeholder]=$value;
}
$where=['entity_type IN ('.implode(',',$typePlaceholders).')'];
if($entityType!==''){$where[]='entity_type=:filter_entity_type';$params[':filter_entity_type']=$entityType;}
if($entityId>0){$where[]='entity_id=:filter_entity_id';$params[':filter_entity_id']=$entityId;}
$whereSql=implode(' AND ',$where);
$count=$db->prepare("SELECT COUNT(*) FROM audit_logs WHERE $whereSql");
$count->execute($params);
$count=(int)$count->fetchColumn();
$stmt=$db->prepare("SELECT id,action,entity_type,entity_id,created_at
 FROM audit_logs WHERE $whereSql
 ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->execute(array_merge($params,[':limit'=>$limit,':offset'=>$offset]));
$items=$stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($items as &$item){
    $item['id']=(int)$item['id'];
    $item['entity_id']=$item['entity_id']===null?null:(int)$item['entity_id'];
}
unset($item);
paginatedResponse($items,(int)$count,$page,$limit);
