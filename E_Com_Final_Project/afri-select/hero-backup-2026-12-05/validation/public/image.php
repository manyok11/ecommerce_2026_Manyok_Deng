<?php
define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';
$name = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) { http_response_code(404); exit; }
$candidates = [APP_ROOT . '/storage/product-images/' . $name, APP_ROOT . '/public/uploads/products/' . $name];
$file = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate) && !is_link($candidate)) { $file = $candidate; break; }
}
if (!$file) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
$allowed = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = substr($name, strrpos($name, '.') + 1);
if (($allowed[$ext] ?? '') !== $mime || !@getimagesize($file)) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="product-image.' . $ext . '"');
header('Cache-Control: public, max-age=86400, immutable');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');
readfile($file);
