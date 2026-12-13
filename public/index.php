<?php
declare(strict_types=1);

/*
 * EthioDeploy serves only /public. The legacy application remains outside the
 * web root; this dispatcher exposes only approved entry points and static assets.
 */
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = ltrim($path, '/');
if ($path === '' || $path === 'index.php') $path = 'index.php';

$entryPoints = ['index.php','setup.php','app.php','data.php','export.php','receipt.php','logout.php'];
if (in_array($path, $entryPoints, true)) {
    require $root . DIRECTORY_SEPARATOR . $path;
    exit;
}

if (preg_match('#^(assets|uploads)/([A-Za-z0-9_./-]+)$#', $path, $m)) {
    $base = realpath($root . DIRECTORY_SEPARATOR . $m[1]);
    $file = realpath($root . DIRECTORY_SEPARATOR . $path);
    $allowed = ['css','js','png','jpg','jpeg','webp','gif','svg','ico','woff','woff2','ttf'];
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($base && $file && str_starts_with($file, $base . DIRECTORY_SEPARATOR) && is_file($file) && in_array($ext,$allowed,true)) {
        $types = ['css'=>'text/css; charset=utf-8','js'=>'application/javascript; charset=utf-8','svg'=>'image/svg+xml','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp','gif'=>'image/gif','ico'=>'image/x-icon','woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf'];
        header('Content-Type: '.$types[$ext]);
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }
}
http_response_code(404);
echo 'Not found';
