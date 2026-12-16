<?php
session_start();
require_once __DIR__.'/config/config.php';
try {
    if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) go('setup.php');
} catch (Throwable $x) {
    http_response_code(200);
    exit('<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>JJ Inventory setup</title></head><body style="font-family:Arial,sans-serif;max-width:680px;margin:10vh auto;padding:24px"><h1>Database setup required</h1><p>Add the EthioDeploy MySQL addon, then import <code>database/schema.sql</code> using the Database tab. Refresh this page after the import completes.</p></body></html>');
}
if(isset($_SESSION['user_id'])) go('app.php?page=dashboard');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $q=db()->prepare("SELECT * FROM users WHERE username=? AND active=1 LIMIT 1");$q->execute([trim($_POST['username']??'')]);$u=$q->fetch();
 if($u&&password_verify($_POST['password']??'',$u['password'])){session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['username']=$u['username'];$_SESSION['name']=$u['name'];$_SESSION['role']=$u['role'];$_SESSION['csrf']=bin2hex(random_bytes(32));audit('LOGIN','user',(int)$u['id']);go('app.php?page=dashboard');}
 $error='Invalid username or password.';
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=APP_NAME?></title><link rel="stylesheet" href="assets/css/app.css"></head><body class="login"><div class="login-card"><div class="logo">⚙</div><h1>Welcome to <?=e(brand_name())?></h1><p class="login-welcome">Manage your spare parts, inventory, sales and purchasing in one place.</p><?php if($error):?><div class="alert danger"><?=e($error)?></div><?php endif;?><form method="post"><label>Username / የተጠቃሚ ስም</label><input name="username" required autofocus><label>Password / የይለፍ ቃል</label><input name="password" type="password" required><button class="btn primary full">Sign in / ግባ</button></form><div class="login-footer"><a href="https://beacons.ai/yibeltaltegene?__v=t1797439931798" target="_blank" rel="noopener noreferrer">Powered by <strong>Spark Engineering And Tech Solutions</strong></a></div></div></body></html>