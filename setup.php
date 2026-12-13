<?php
session_start();
require_once __DIR__.'/config/config.php';
try {
    if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) go('index.php');
} catch (Throwable $x) {
    http_response_code(503);
    exit('Import database/schema.sql into your empty MySQL database before creating the administrator.');
}
if (empty($_SESSION['setup_token'])) $_SESSION['setup_token']=bin2hex(random_bytes(32));
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['setup_token'], $_POST['token'] ?? '')) exit('Invalid setup token.');
    $username=trim($_POST['username'] ?? '');
    $name=trim($_POST['name'] ?? '');
    $password=(string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username) || $name==='' || strlen($password)<12) {
        $error='Use a 3–40 character username, enter your name, and choose a password of at least 12 characters.';
    } else {
        $hash=password_hash($password,PASSWORD_DEFAULT);
        $q=db()->prepare("INSERT INTO users(username,password,name,role,active) VALUES(?,?,?,'admin',1)");
        $q->execute([$username,$hash,$name]);
        unset($_SESSION['setup_token']);
        go('index.php');
    }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>First-time setup · JJ Inventory</title><link rel="stylesheet" href="assets/css/app.css"></head><body class="login"><div class="login-card"><div class="logo">⚙</div><h1>Create your administrator</h1><p class="login-welcome">This one-time setup creates the first administrator account for this installation.</p><?php if($error):?><div class="alert danger"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="token" value="<?=e($_SESSION['setup_token'])?>"><label>Full name</label><input name="name" required><label>Username</label><input name="username" required minlength="3" maxlength="40" pattern="[A-Za-z0-9_.-]+"><label>Password (minimum 12 characters)</label><input name="password" type="password" required minlength="12"><button class="btn primary full">Create administrator</button></form><div class="login-footer">Powered by <strong>Spark Engineering And Tech Solutions</strong></div></div></body></html>