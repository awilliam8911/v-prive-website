<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('themes.manage');
$pdo=velora_db();
$role=$pdo->prepare("SELECT 1 FROM admin_user_roles aur JOIN roles r ON r.id=aur.role_id WHERE aur.admin_user_id=:id AND r.role_key='super_admin' LIMIT 1");
$role->execute(['id'=>(int)$actor['id']]);
if(!$role->fetchColumn()){http_response_code(403);exit('Only the Super Admin can change the public website theme.');}
function admin_themes_h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$themes=[
 'editorial-noir'=>['name'=>'Velora Editorial Noir','mood'=>'Immersive · editorial · image-led','description'=>'A deep charcoal canvas, champagne accents, expressive serif typography and spacious profile discovery. Inspired by the breadth and editorial navigation patterns seen in the benchmark research.','preview'=>'A dramatic, gallery-forward presentation with clear paths into profiles, services and destinations.'],
 'champagne-atelier'=>['name'=>'Velora Champagne Atelier','mood'=>'Light · curated · understated','description'=>'Warm ivory surfaces, ink typography, restrained champagne details and generous whitespace. Inspired by the benchmarks’ more focused, curated luxury journeys.','preview'=>'A quieter boutique presentation with refined cards, calmer contrast and a concise concierge journey.'],
];
$selected='editorial-noir';
$stmt=$pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key='appearance.theme' AND is_sensitive=0 LIMIT 1");
$stmt->execute();$stored=$stmt->fetchColumn();
if(is_string($stored)&&isset($themes[$stored]))$selected=$stored;
$errors=[];$notice='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload the page and try again.';
 else{
  $choice=$_POST['theme']??null;
  if(!is_string($choice)||!isset($themes[$choice]))$errors[]='Choose one of the approved Velora themes.';
  else{
   try{
    $pdo->beginTransaction();
    $save=$pdo->prepare("INSERT INTO site_settings(setting_key,setting_value,is_sensitive,updated_by) VALUES('appearance.theme',:value,0,:actor) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),is_sensitive=0,updated_by=VALUES(updated_by)");
    $save->execute(['value'=>$choice,'actor'=>(int)$actor['id']]);
    velora_admin_audit((int)$actor['id'],'appearance.theme_changed','site_settings','appearance.theme','success',['theme'=>$choice]);
    $pdo->commit();
    header('Location:/admin/themes.php?saved='.rawurlencode($choice),true,303);exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Website theme update failed: '.$e->getMessage());$errors[]='The website theme could not be saved.';}
  }
 }
}
if(isset($_GET['saved'])&&is_string($_GET['saved'])&&isset($themes[$_GET['saved']])){$selected=$_GET['saved'];$notice='The public website theme has been updated.';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website Themes | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Super Admin · Appearance</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_themes_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Website configuration</p><h1>Website themes</h1><p class="admin-intro">Choose the visual direction used by the public website. Both themes share the same profiles, photographs, pages, services, enquiries, memberships, payment preferences and verified business information. This changes presentation only.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_themes_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_themes_h($error)?></p><?php endforeach;?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_themes_h(velora_admin_csrf())?>"><fieldset class="theme-choice-list"><legend>Active public theme</legend><?php foreach($themes as $key=>$theme):?><label class="theme-choice"><input type="radio" name="theme" value="<?=admin_themes_h($key)?>" <?=$selected===$key?'checked':''?>><span class="theme-choice-content"><span class="theme-choice-name"><?=admin_themes_h($theme['name'])?></span><span class="theme-choice-mood"><?=admin_themes_h($theme['mood'])?></span><span class="theme-preview theme-preview--<?=admin_themes_h($key)?>" aria-hidden="true"><span class="theme-preview-top"><i></i><i></i><i></i></span><span class="theme-preview-hero"><span class="theme-preview-kicker">VELORA PRIVÉ</span><span class="theme-preview-heading">The art of<br>private luxury</span><span class="theme-preview-button">Discover</span></span><span class="theme-preview-cards"><i></i><i></i><i></i></span></span><span class="theme-choice-description"><?=admin_themes_h($theme['description'])?></span><span class="theme-choice-note"><?=admin_themes_h($theme['preview'])?></span></span></label><?php endforeach;?></fieldset><div class="admin-form-actions"><button class="admin-button" type="submit">Save and activate theme</button><a class="admin-button admin-button--quiet" href="/">View public website</a></div></form><section class="admin-panel"><h2>What the theme switch changes</h2><ul><li>Colour palette, typography and visual hierarchy.</li><li>Card, button, navigation and section presentation.</li><li>Responsive spacing and selected layout refinements.</li><li>Public theme selection is stored in SQL and can be changed again at any time.</li></ul><p class="admin-muted-note">It does not replace profile photographs, invent profile information, publish unapproved material, alter booking status, change private commercial arrangements or remove any of the five existing payment methods.</p></section><p class="admin-footer">Theme changes are restricted to the Super Admin and recorded in the audit history. The application source, PHP, JavaScript and server configuration remain protected from the content editor.</p></main></body></html>
