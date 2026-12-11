<?php
declare(strict_types=1);
require __DIR__ . '/includes/member-lib.php'; member_session_start();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['csrf'])) { header('Content-Type: application/json; charset=UTF-8'); header('Cache-Control: no-store'); echo json_encode(['token'=>member_csrf()]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !member_check_csrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid or expired session token.'); }
$action = (string)($_POST['action'] ?? 'login');
if ($action === 'logout') { $_SESSION = []; $cookie = session_get_cookie_params(); session_destroy(); setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$cookie['path'],'domain'=>$cookie['domain'],'secure'=>$cookie['secure'],'httponly'=>$cookie['httponly'],'samesite'=>$cookie['samesite'] ?? 'Strict']); member_redirect('/login/'); }
if ($action === 'change_password') {
  $user = member_require_login(); $email = strtolower((string)$user['email']); $users = member_users();
  $old = (string)($_POST['old_password'] ?? ''); $new = (string)($_POST['new_password'] ?? '');
  if (!password_verify($old, (string)$users[$email]['password_hash']) || strlen($new) < 12 || strlen($new) > 200) member_redirect('/member-area.php?status=invalid');
  $users[$email]['password_hash'] = password_hash($new, PASSWORD_DEFAULT); member_save_users($users); session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(32)); $_SESSION['member_last']=time(); $_SESSION['member_rotated']=time(); member_redirect('/member-area.php?status=password_changed');
}
$email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? '');
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown'); if(!member_login_allowed($ip,$email)) member_redirect('/login/?status=rate_limited');
if(strlen($password)>200) member_redirect('/login/?status=invalid');
$users = member_users(); $record = $users[$email] ?? null;
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_array($record) || !($record['active'] ?? false) || !password_verify($password, (string)($record['password_hash'] ?? ''))) { usleep(250000); member_redirect('/login/?status=invalid'); }
member_login_clear($ip,$email); member_record_login($email); session_regenerate_id(true); $_SESSION['member_email'] = $email; $_SESSION['member_last']=time(); $_SESSION['member_rotated']=time(); $_SESSION['csrf'] = bin2hex(random_bytes(32)); member_redirect('/member-area.php');
?>