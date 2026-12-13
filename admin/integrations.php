<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/admin-layout.php';
$actor=velora_admin_require('integrations.manage');$pdo=velora_db();require_once dirname(__DIR__).'/includes/webhook-outbox.php';
function admin_integrations_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$errors=[];$notice='';
$editId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$editId=is_int($editId)&&$editId>0?$editId:0;$editEndpoint=null;
if($editId){$q=$pdo->prepare('SELECT id,endpoint_name,endpoint_url,event_filter_json FROM webhook_endpoints WHERE id=:id');$q->execute(['id'=>$editId]);$editEndpoint=$q->fetch();if(!$editEndpoint){http_response_code(404);exit('Webhook integration not found.');}}
$deliveries=$pdo->query('SELECT d.id,d.event_key,d.delivery_status,d.attempt_count,d.last_http_status,d.last_error,d.created_at,d.delivered_at,e.endpoint_name FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id=d.endpoint_id ORDER BY d.id DESC LIMIT 50')->fetchAll();
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $action=(string)($_POST['action']??'');
  try{
   $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);$id=is_int($id)&&$id>0?$id:0;
   if($action==='save'){
    $events=preg_split('/\s*,\s*/',trim((string)($_POST['events']??'')),-1,PREG_SPLIT_NO_EMPTY)?:[];
    velora_webhook_register($pdo,(string)($_POST['name']??''),(string)($_POST['url']??''),$events,(string)($_POST['secret']??''),(int)$actor['id'],$id?:null);
    $notice='Webhook configuration saved encrypted and left disabled. Enable it only after the receiver is ready.';
   }elseif($action==='toggle'&&$id>0){
    $enabled=(string)($_POST['enabled']??'')==='1'?1:0;
    $q=$pdo->prepare('UPDATE webhook_endpoints SET is_enabled=:enabled,updated_by=:actor WHERE id=:id');$q->execute(['enabled'=>$enabled,'actor'=>(int)$actor['id'],'id'=>$id]);
    velora_admin_audit((int)$actor['id'],'integration.webhook_toggled','webhook_endpoint',(string)$id,'success',['enabled'=>(bool)$enabled]);
    $notice=$enabled?'Webhook enabled.':'Webhook disabled.';
   }else throw new RuntimeException('Choose a valid integration action.');
  }catch(Throwable $e){$errors[]=$e instanceof InvalidArgumentException?$e->getMessage():'The integration could not be saved. Check private key storage, PHP sodium and database migrations.';error_log('Webhook integration update failed: '.$e->getMessage());}
 }
}
$items=$pdo->query("SELECT id,endpoint_name,endpoint_url,event_filter_json,is_enabled,created_at,updated_at FROM webhook_endpoints ORDER BY id DESC LIMIT 100")->fetchAll();
$csrf=velora_admin_csrf();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Integrations | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css"></head><body class="admin-page admin-body"><?php velora_admin_render_header($actor, ''); ?><main class="admin-shell"><header class="admin-header"><div><p class="admin-eyebrow">Super Admin</p><h1>Integrations</h1><p>Signed outbound webhooks with encrypted secrets, delivery retries and audit history.</p></div></header>
<?php if($notice!==''):?><p class="admin-notice" role="status"><?=admin_integrations_h($notice)?></p><?php endif;?>
<?php foreach($errors as $error):?><p class="admin-error" role="alert"><?=admin_integrations_h($error)?></p><?php endforeach;?>
<section class="admin-card"><h2><?=$editEndpoint?'Rotate or update webhook':'Add webhook'?></h2><p>Use an HTTPS endpoint on a public hostname. Secrets are encrypted in the database. The private encryption key is stored in <code>velora-private/webhook-encryption.key</code> and must be backed up separately.</p><form method="post"><input type="hidden" name="id" value="<?=$editEndpoint?(int)$editEndpoint['id']:0?>"><input type="hidden" name="csrf_token" value="<?=admin_integrations_h($csrf)?>"><input type="hidden" name="action" value="save"><label>Name<input name="name" maxlength="120" required value="<?=admin_integrations_h((string)($editEndpoint['endpoint_name']??''))?>"></label><label>HTTPS endpoint URL<input type="url" name="url" maxlength="2048" required placeholder="https://example.com/webhooks/velora" value="<?=admin_integrations_h((string)($editEndpoint['endpoint_url']??''))?>"></label><label>Event keys (comma separated)<input name="events" required placeholder="booking.scheduled,booking.rescheduled,booking.status_changed" value="<?=admin_integrations_h(implode(', ',json_decode((string)($editEndpoint['event_filter_json']??'[]'),true)?:[]))?>"></label><label>Signing secret (32–512 characters)<input type="password" name="secret" minlength="32" maxlength="512" autocomplete="new-password" required></label><button type="submit"><?=$editEndpoint?'Save and disable until re-enabled':'Save disabled webhook'?></button></form></section>
<section class="admin-card"><h2>Configured webhooks</h2><?php if(!$items):?><p>No webhook endpoints configured.</p><?php else:?><div class="admin-table-wrap"><table><thead><tr><th>Name</th><th>Endpoint</th><th>Events</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($items as $item):?><tr><td><a href="/admin/integrations.php?id=<?=(int)$item['id']?>"><?=admin_integrations_h((string)$item['endpoint_name'])?></a></td><td><?=admin_integrations_h((string)$item['endpoint_url'])?></td><td><?=admin_integrations_h(implode(', ',json_decode((string)$item['event_filter_json'],true)?:[]))?></td><td><?=$item['is_enabled']?'Enabled':'Disabled'?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_integrations_h($csrf)?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><input type="hidden" name="enabled" value="<?=$item['is_enabled']?'0':'1'?>"><button type="submit"><?=$item['is_enabled']?'Disable':'Enable'?></button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<section class="admin-card"><h2>Recent delivery attempts</h2><?php if(!$deliveries):?><p>No webhook deliveries have been queued.</p><?php else:?><div class="admin-table-wrap"><table><thead><tr><th>Created</th><th>Endpoint</th><th>Event</th><th>Status</th><th>Attempts</th><th>HTTP</th><th>Last error</th></tr></thead><tbody><?php foreach($deliveries as $delivery):?><tr><td><?=admin_integrations_h((string)$delivery['created_at'])?></td><td><?=admin_integrations_h((string)$delivery['endpoint_name'])?></td><td><?=admin_integrations_h((string)$delivery['event_key'])?></td><td><?=admin_integrations_h((string)$delivery['delivery_status'])?></td><td><?=(int)$delivery['attempt_count']?></td><td><?=admin_integrations_h((string)($delivery['last_http_status']??'—'))?></td><td><?=admin_integrations_h((string)($delivery['last_error']??''))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<section class="admin-card"><h2>Delivery worker</h2><p>Schedule <code>scripts/dispatch-webhooks.php</code> through cPanel Cron Jobs after confirming the PHP CLI path with HostSailor. The worker sends at most 25 due messages per run, signs the exact JSON body with HMAC-SHA256, disables redirects, pins DNS to a public IPv4 address and retries transient failures with exponential backoff. It never follows private-network or local destinations.</p></section></main></body></html>
