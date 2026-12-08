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
 'classic'=>['name'=>'Current Velora Theme','mood'=>'Original · unchanged · default','description'=>'The exact visual design currently used by Velora Privé. This remains the default and is preserved as-is.','preview'=>'Your existing live design, with no alternate theme overrides.'],
 'discovery-noir'=>['name'=>'Velora Discovery Noir','mood'=>'Dramatic · discovery-led · directory-first','description'=>'A charcoal and champagne editorial system with refined portrait cards, clear discovery surfaces and stronger visual structure for profile, service and destination browsing. Inspired by Dolls & Roses’ broad model, city and feature discovery architecture.','preview'=>'A richer browse-and-discover journey; all existing profiles, routes and photographs remain in place.'],
 'concierge-ivory'=>['name'=>'Velora Concierge Ivory','mood'=>'Warm · editorial · concierge-led','description'=>'A warm ivory canvas, literary typography, calm spacing and understated cards. Inspired by XO Love’s curated roster, service-led entry points and discreet concierge storytelling.','preview'=>'A quieter boutique experience that brings editorial content, privacy messaging and direct enquiry paths forward.'],
];
$selected='classic';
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
   $selected=$choice;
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
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website Themes | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208-themes"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Super Admin · Appearance</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_themes_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Website configuration</p><h1>Website themes</h1><p class="admin-intro">The current Velora design remains the default. You can switch to either of two additional design systems at any time. Theme changes affect visual presentation only: the same approved SQL content, profiles, photographs, routes, services, booking flow, payment preferences and business information remain in use.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_themes_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_themes_h($error)?></p><?php endforeach;?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_themes_h(velora_admin_csrf())?>"><fieldset class="theme-choice-list"><legend>Choose the public website appearance</legend><?php foreach($themes as $key=>$theme):?><label class="theme-choice theme-choice--<?=admin_themes_h($key)?>"><input type="radio" name="theme" value="<?=admin_themes_h($key)?>" <?=$selected===$key?'checked':''?>><span class="theme-choice-content"><span class="theme-choice-name"><?=admin_themes_h($theme['name'])?></span><span class="theme-choice-mood"><?=admin_themes_h($theme['mood'])?></span><span class="theme-preview theme-preview--<?=admin_themes_h($key)?>" aria-hidden="true"><span class="theme-preview-top"><i></i><i></i><i></i></span><span class="theme-preview-hero"><span class="theme-preview-kicker">VELORA PRIVÉ</span><span class="theme-preview-heading">The art of<br>private luxury</span><span class="theme-preview-button">Discover</span></span><span class="theme-preview-cards"><i></i><i></i><i></i></span></span><span class="theme-choice-description"><?=admin_themes_h($theme['description'])?></span><span class="theme-choice-note"><?=admin_themes_h($theme['preview'])?></span><?php if($key==='classic'):?><span class="theme-default-label">Default · original website design</span><?php endif;?></span></label><?php endforeach;?></fieldset><div class="admin-form-actions"><button class="admin-button" type="submit">Save and activate theme</button><a class="admin-button admin-button--quiet" href="/" target="_blank" rel="noopener noreferrer">Preview public website</a></div></form><section class="admin-panel"><h2>Theme safeguards</h2><ul><li>The original theme is preserved and remains the default until you choose another.</li><li>Theme selection is stored in SQL; returning to the original restores the current design.</li><li>Only the Super Admin can change the active theme; every change is recorded in the audit history.</li><li>No theme can change profile records, replace photographs, publish unapproved content, alter bookings or remove payment methods.</li></ul><p class="admin-muted-note">The two alternatives are original Velora design systems informed by the benchmarks’ broad discovery and curated concierge patterns. They do not copy third-party branding, text, photographs or proprietary layouts.</p></section><p class="admin-footer">The theme switcher changes approved CSS presentation only. It does not provide code execution or access to server configuration.</p></main></body></html>
