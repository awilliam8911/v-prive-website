<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('settings.manage');$pdo=velora_db();
function admin_settings_h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$definitions=[
 'contact.whatsapp_number'=>['label'=>'WhatsApp number','help'=>'International format; digits, spaces, +, brackets and hyphens are accepted.'],
 'contact.telegram_username'=>['label'=>'Telegram username','help'=>'Username only, without the @ symbol.'],
 'contact.instagram_url'=>['label'=>'Instagram profile URL','help'=>'HTTPS URL on instagram.com. Leave blank if not configured.'],
 'contact.facebook_url'=>['label'=>'Facebook page URL','help'=>'HTTPS URL on facebook.com. Leave blank if not configured.'],
 'contact.linkedin_url'=>['label'=>'LinkedIn page URL','help'=>'HTTPS URL on linkedin.com. Leave blank if not configured.'],
];
$values=array_fill_keys(array_keys($definitions),'');$q=$pdo->query("SELECT setting_key,setting_value FROM site_settings WHERE is_sensitive=0");
foreach($q->fetchAll() as $row)if(array_key_exists((string)$row['setting_key'],$values))$values[(string)$row['setting_key']]=(string)($row['setting_value']??'');
$errors=[];$notice='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $input=[];foreach($definitions as $key=>$definition){$postName=str_replace('.','_',$key);$raw=$_POST[$postName]??'';if(!is_string($raw)){$errors[]='Enter text values for contact channels.';$input[$key]='';}else $input[$key]=trim($raw);}
  $whatsapp=$input['contact.whatsapp_number'];
  if($whatsapp!==''&&(!preg_match('/^[+0-9 ()-]+$/',$whatsapp)||strlen(preg_replace('/\D/','',$whatsapp)??'')<8||strlen(preg_replace('/\D/','',$whatsapp)??'')>15))$errors[]='Enter a valid international WhatsApp number or leave it blank.';
  $telegram=ltrim($input['contact.telegram_username'],'@');
  if($telegram!==''&&!preg_match('/^[A-Za-z0-9_]{5,32}$/',$telegram))$errors[]='Enter a valid Telegram username (5–32 letters, numbers or underscores).';
  $socialHosts=['contact.instagram_url'=>['instagram.com','www.instagram.com'],'contact.facebook_url'=>['facebook.com','www.facebook.com','m.facebook.com'],'contact.linkedin_url'=>['linkedin.com','www.linkedin.com']];
  foreach($socialHosts as $key=>$hosts){$url=$input[$key];if($url==='')continue;$parts=parse_url($url);$host=strtolower((string)($parts['host']??''));if(!is_array($parts)||($parts['scheme']??'')!=='https'||!in_array($host,$hosts,true)||isset($parts['user'])||isset($parts['pass'])||strlen($url)>500)$errors[]='Use a valid HTTPS profile URL for '.$definitions[$key]['label'].'.';}
  if($errors===[]){
   $input['contact.whatsapp_number']=preg_replace('/\D/','',$whatsapp)??'';
   $input['contact.telegram_username']=$telegram;
   $pdo->beginTransaction();
   try{
    $save=$pdo->prepare('INSERT INTO site_settings(setting_key,setting_value,is_sensitive,updated_by) VALUES(:key,:value,0,:actor) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),is_sensitive=0,updated_by=VALUES(updated_by)');
    foreach($input as $key=>$value)$save->execute(['key'=>$key,'value'=>$value,'actor'=>(int)$actor['id']]);
    velora_admin_audit((int)$actor['id'],'settings.contact_channels_saved','site_settings','contact_channels','success',['configured'=>array_keys(array_filter($input,static fn($v)=>$v!==''))]);
    $pdo->commit();header('Location:/admin/settings.php?saved=1',true,303);exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Contact channel settings save failed: '.$e->getMessage());$errors[]='Contact channel settings could not be saved.';}
  }
  $values=$input;
 }
}
if(isset($_GET['saved']))$notice='Public contact channels saved.';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Contact Channels | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_settings_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Website settings</p><h1>Public contact channels</h1><?php if(velora_admin_can('themes.manage')):?><p><a class="admin-button admin-button--quiet" href="/admin/themes.php">Manage website themes and appearance</a></p><?php endif;?><p class="admin-intro">Configure only contact links the business has approved. Blank fields remain unpublished. Values are validated and only these explicitly public fields can be returned by the public endpoint; database credentials and other sensitive settings are never exposed.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_settings_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_settings_h($error)?></p><?php endforeach;?><section class="admin-panel"><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_settings_h(velora_admin_csrf())?>"><?php foreach($definitions as $key=>$definition):?><label><?=admin_settings_h($definition['label'])?><?php if(str_ends_with($key,'_url')):?><input type="url" name="<?=admin_settings_h(str_replace('.','_',$key))?>" maxlength="500" value="<?=admin_settings_h($values[$key])?>" placeholder="https://"><?php else:?><input type="text" name="<?=admin_settings_h($key)?>" maxlength="80" value="<?=admin_settings_h($values[$key])?>"><?php endif;?><small><?=admin_settings_h($definition['help'])?></small></label><?php endforeach;?><button class="admin-button" type="submit">Save contact channels</button></form></section><p class="admin-footer">Saving empty fields removes those links from the public navigation. Changes are audited.</p></main></body></html>
