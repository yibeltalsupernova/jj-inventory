<?php
declare(strict_types=1);

const APP_NAME = 'Spare Parts ERP';

/**
 * EthioDeploy injects DATABASE_URL for its managed MySQL addon.
 * XAMPP remains supported through the local defaults below.
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $url = getenv('DATABASE_URL');
    if ($url) {
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || empty($parts['path']) || !isset($parts['user'], $parts['pass'])) {
            throw new RuntimeException('DATABASE_URL is not a valid MySQL connection URL.');
        }
        $host = $parts['host'];
        $port = (int)($parts['port'] ?? 3306);
        $name = ltrim($parts['path'], '/');
        $user = rawurldecode($parts['user']);
        $pass = rawurldecode($parts['pass']);
    } else {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = (int)(getenv('DB_PORT') ?: 3306);
        $name = getenv('DB_NAME') ?: 'spareparts';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '';
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) exit('Security token expired.'); }
function auth(): void {
    if (empty($_SESSION['user_id'])) go('index.php');
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try {
        $q = db()->prepare('SELECT role, active FROM users WHERE id=?');
        $q->execute([(int)$_SESSION['user_id']]);
        $u = $q->fetch();
    } catch (Throwable $x) { return; }
    if (!$u || !(int)$u['active']) { $_SESSION = []; session_destroy(); go('index.php'); }
    $_SESSION['role'] = $u['role'];
}
function require_roles(array $roles): void { if (!in_array(user_role(), $roles, true)) { http_response_code(403); exit('Forbidden: your role cannot use this page.'); } }
function page_roles(): array { return ['purchases'=>['admin','manager','storekeeper'], 'expenses'=>['admin','manager'], 'reports'=>['admin','manager'], 'developer'=>['admin']]; }
function can_see(string $page): bool { $r = page_roles(); return !isset($r[$page]) || in_array(user_role(), $r[$page], true); }
function user_role(): string { return strtolower(trim((string)($_SESSION['role'] ?? ''))); }
function admin(): bool { return user_role() === 'admin'; }
function can_manage_data(): bool { return in_array(user_role(), ['admin', 'manager'], true); }
function require_admin(): void { if (!admin()) { http_response_code(403); exit('Forbidden'); } }
function require_data_manager(): void { if (!can_manage_data()) { http_response_code(403); exit('Data Management is available only to administrators and managers.'); } }
function go($u): never { header('Location:'.$u); exit; }
function flash($m, $t='success'): void { $_SESSION['flash']=['m'=>$m,'t'=>$t]; }
function setting($k, $d=''): string { try { $q=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?'); $q->execute([$k]); $v=$q->fetchColumn(); return $v===false?$d:(string)$v; } catch (Throwable $x) { return $d; } }
function money($v): string { return number_format((float)$v,2).' '.e(setting('currency','ETB')); }
function brand_name(): string { return setting('shop_name','Spare Parts Shop'); }
function brand_logo(): string { return setting('shop_logo',''); }
function audit($a, $e, $id=0, $d=''): void { try { db()->prepare('INSERT INTO audit_logs(user_id,action,entity,entity_id,details)VALUES(?,?,?,?,?)')->execute([$_SESSION['user_id']??null,$a,$e,$id,$d]); } catch (Throwable $x) {} }
