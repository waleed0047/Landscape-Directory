<?php
// Only for local testing with: php -S localhost:8000 router.php
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = __DIR__ . $p;
if (preg_match('~^/(data|core|templates)/~', $p) || preg_match('~\.(json|log|lock|tmp|md|bak)$~', $p)) { http_response_code(403); exit; }
if ($p !== '/' && (is_file($f) || (is_dir($f) && is_file(rtrim($f, '/') . '/index.php')))) return false;
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';
require __DIR__ . '/index.php';
