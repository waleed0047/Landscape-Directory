<?php
define('BASE', rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/'));
require dirname(__DIR__) . '/core/bootstrap.php';
require dirname(__DIR__) . '/core/adminlib.php';
sess();
header('X-Frame-Options: DENY'); header('X-Robots-Tag: noindex, nofollow');

function auth_page($title, $body) {
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . '</title><link rel="stylesheet" href="' . asset('css/admin.css') . '"></head><body class="auth"><form method="post" class="authbox">' . '<h1>' . e(site_name()) . '</h1><p class="muted">' . e($title) . '</p>';
    $f = flash(); if ($f) echo '<div class="notice ' . ($f[1] === 'err' ? 'err' : 'ok') . '" role="alert">' . e($f[0]) . '</div>';
    echo csrf_field() . $body . '</form></body></html>'; exit;
}
function client_key() { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|salt-olx'); }

$users = db_read('users', []);
if (!$users) { // first-run setup
    if (is_post() && csrf_ok()) {
        $u = preg_replace('/[^A-Za-z0-9_.@-]/', '', post('username')); $pw = (string)($_POST['password'] ?? '');
        if (strlen($u) < 3) flash('Username must be at least 3 characters.', 'err');
        elseif (strlen($pw) < 10) flash('Password must be at least 10 characters.', 'err');
        elseif ($pw !== (string)($_POST['password2'] ?? '')) flash('Passwords do not match.', 'err');
        else { db_write('users', [['id' => bin2hex(random_bytes(4)), 'username' => $u, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'created' => date('c')]]); session_regenerate_id(true); flash('Admin account created. Please log in.', 'ok'); redirect(aurl('dashboard')); }
        redirect(aurl('dashboard'));
    }
    auth_page('Create your admin account', '<label class="f">Username<input name="username" required minlength="3" autocomplete="username"></label><label class="f">Password (10+ characters)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label><label class="f">Repeat password<input type="password" name="password2" required autocomplete="new-password"></label><button class="btn">Create account</button>');
}
if (get('p') === 'logout' && is_post() && csrf_ok()) { $_SESSION = []; session_destroy(); redirect(aurl('dashboard')); }

if (!is_admin()) {
    $att = db_read('attempts', []); $k = client_key(); $a = $att[$k] ?? ['n' => 0, 'lock' => 0];
    if (is_post()) {
        if (!csrf_ok()) flash('Session expired. Try again.', 'err');
        elseif ($a['lock'] > time()) flash('Too many failed attempts. Try again in ' . ceil(($a['lock'] - time()) / 60) . ' minutes.', 'err');
        else {
            $ok = false; $uid = null; $name = post('username'); $pw = (string)($_POST['password'] ?? '');
            foreach ($users as $u) if (hash_equals(strtolower($u['username']), strtolower($name)) && password_verify($pw, $u['hash'])) { $ok = true; $uid = $u['id']; }
            if ($ok) {
                unset($att[$k]); db_write('attempts', $att); session_regenerate_id(true);
                $_SESSION = ['uid' => $uid, 'last' => time(), 'ua' => hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''), 'csrf' => bin2hex(random_bytes(24))];
                redirect(aurl(get('p', 'dashboard')));
            }
            $a['n']++; if ($a['n'] >= 5) { $a['lock'] = time() + 900; $a['n'] = 0; }
            $att[$k] = $a; db_write('attempts', $att); usleep(600000);
            flash('Incorrect username or password.', 'err');
        }
        redirect($_SERVER['REQUEST_URI']);
    }
    auth_page('Admin login', '<label class="f">Username<input name="username" required autocomplete="username" autofocus></label><label class="f">Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn">Log in</button>');
}

if (is_post() && !csrf_ok()) { flash('Your session expired – nothing was saved. Please try again.', 'err'); redirect(aurl(get('p', 'dashboard'))); }
require __DIR__ . '/pages.php';
$routes = ['dashboard' => 'pg_dashboard', 'businesses' => 'pg_businesses', 'business_edit' => 'pg_business_edit', 'blog' => 'pg_blog', 'blog_edit' => 'pg_blog_edit', 'categories' => 'pg_categories', 'pages' => 'pg_pages', 'theme' => 'pg_theme', 'map' => 'pg_map', 'seo' => 'pg_seo', 'media' => 'pg_media', 'inbox' => 'pg_inbox', 'settings' => 'pg_settings', 'backup' => 'pg_backup', 'upload' => 'pg_upload', 'ping' => 'pg_ping'];
$fn = $routes[get('p', 'dashboard')] ?? 'pg_dashboard';
$fn();
