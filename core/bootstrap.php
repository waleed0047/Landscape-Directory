<?php
if (!defined('ROOT')) define('ROOT', dirname(__DIR__));
define('DATA', ROOT . '/data');
define('UPLOADS', ROOT . '/uploads');
if (!defined('BASE')) define('BASE', '');
@ini_set('display_errors', '0'); @ini_set('log_errors', '1'); @ini_set('error_log', DATA . '/error.log');
error_reporting(E_ALL);
date_default_timezone_set('America/New_York');

/* ---------- fallbacks when the PHP mbstring extension is missing ---------- */
if (!function_exists('mb_strlen')) { function mb_strlen($s) { return function_exists('iconv_strlen') ? (int)iconv_strlen((string)$s, 'UTF-8') : strlen((string)$s); } }
if (!function_exists('mb_substr')) { function mb_substr($s, $a, $l = null) { return function_exists('iconv_substr') ? (string)iconv_substr((string)$s, $a, $l === null ? PHP_INT_MAX : $l, 'UTF-8') : substr((string)$s, $a, $l === null ? strlen((string)$s) : $l); } }

/* ---------- basics ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url($p = '') { return BASE . '/' . ltrim($p, '/'); }
function asset($p) { $f = ROOT . '/assets/' . $p; return url('assets/' . $p) . (is_file($f) ? '?v=' . filemtime($f) : ''); }
function slugify($s) { $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$s), '-')); return $s !== '' ? $s : 'item'; }
function post($k, $d = '') { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; }
function get($k, $d = '') { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $d; }
function clean_url($u) { $u = trim((string)$u); if ($u === '') return ''; if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u; return filter_var($u, FILTER_VALIDATE_URL) ? $u : ''; }
function clean_phone($p) { return trim(preg_replace('/[^0-9+()\-. x]/', '', (string)$p)); }
function clean_email($m) { $m = trim((string)$m); return filter_var($m, FILTER_VALIDATE_EMAIL) ? $m : ''; }
function clean_hex($c, $d) { return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$c) ? $c : $d; }
function clean_num($v, $min, $max, $d) { return is_numeric($v) ? max($min, min($max, $v + 0)) : $d; }
function clean_html($h) {
    $h = strip_tags((string)$h, '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><blockquote><a><img><hr>');
    $h = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $h);
    $h = preg_replace('/\s(style|srcdoc)\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $h);
    $h = preg_replace('/(href|src)\s*=\s*(["\'])\s*(javascript|data|vbscript):[^"\']*\2/i', '$1="#"', $h);
    return $h;
}
function lines($s) { return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)$s)), 'strlen')); }
function excerpt($t, $n = 160) { $t = trim(preg_replace('/\s+/' , ' ', strip_tags((string)$t))); if (!function_exists('mb_strlen')) return strlen($t) > $n ? rtrim(substr($t, 0, $n - 1)) . '...' : $t; return mb_strlen($t) > $n ? rtrim(mb_substr($t, 0, $n - 1)) . '...' : $t; }
function redirect($p) { header('Location: ' . $p); exit; }

/* ---------- JSON flat-file store (locking, backups, corruption-safe) ---------- */
function db_path($n) { return DATA . '/' . preg_replace('/[^a-z0-9_-]/i', '', $n) . '.json'; }
function db_read($n, $def = []) {
    if (isset($GLOBALS['__dbc'][$n])) return $GLOBALS['__dbc'][$n];
    $f = db_path($n);
    if (!is_file($f)) return $def;
    $raw = '';
    $fp = @fopen($f, 'r');
    if ($fp) { flock($fp, LOCK_SH); $raw = stream_get_contents($fp); flock($fp, LOCK_UN); fclose($fp); }
    $d = json_decode($raw, true);
    if (!is_array($d)) {
        error_log("Corrupted JSON: $n");
        $b = glob(DATA . '/backups/' . $n . '-*.json');
        if ($b) { rsort($b); $d = json_decode((string)file_get_contents($b[0]), true); }
        if (!is_array($d)) return $def;
    }
    return $GLOBALS['__dbc'][$n] = $d;
}
function db_write($n, $data) {
    unset($GLOBALS['__dbc'][$n]);
    $f = db_path($n);
    if (!is_dir(DATA . '/backups')) @mkdir(DATA . '/backups', 0755, true);
    if (is_file($f) && filesize($f) > 2) {
        @copy($f, DATA . '/backups/' . $n . '-' . date('Ymd-His') . '.json');
        $old = glob(DATA . '/backups/' . $n . '-*.json');
        if ($old) { rsort($old); foreach (array_slice($old, 15) as $o) @unlink($o); }
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $lock = fopen($f . '.lock', 'c');
    if (!$lock) return false;
    flock($lock, LOCK_EX);
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = file_put_contents($tmp, $json) !== false && rename($tmp, $f);
    if (!$ok) @unlink($tmp);
    flock($lock, LOCK_UN); fclose($lock);
    return $ok;
}

/* ---------- defaults & settings ---------- */
function theme_defaults() {
    return [
        'brand' => ['name' => 'Ocala Landscape Directory', 'tagline' => 'Local landscaping professionals in Ocala, Florida', 'logo' => '', 'favicon' => ''],
        'colors' => ['primary' => '#173F32', 'secondary' => '#244E3D', 'accent' => '#A5B59A', 'bg' => '#F7F5ED', 'bg2' => '#FCFBF7', 'earth' => '#8B765D', 'text' => '#252B27'],
        'typography' => ['heading' => 'Cormorant Garamond', 'body' => 'Inter', 'base_size' => 17, 'heading_weight' => 600, 'body_weight' => 400],
        'layout' => ['container' => 1200, 'section_space' => 96, 'header' => 'classic', 'footer_cols' => 4, 'button' => 'pill', 'radius' => 14],
        'home' => [
            'hero_title' => 'Search the Right Landscaper for Your Outdoor Space',
            'hero_text' => 'Explore trusted landscaping professionals, discover beautiful outdoor transformations, and find the right team for your next project in Ocala, Florida.',
            'hero_image' => '', 'hero_cta' => 'Find Your Local Landscaper',
            'cta_title' => 'Ready to Transform Your Outdoor Space?', 'cta_text' => 'Browse local landscaping businesses, compare services and get in touch with the right team.', 'cta_button' => 'Explore Local Landscapers',
            'stats' => '', 'featured' => [],
            'sections' => [['id' => 'hero', 'on' => 1], ['id' => 'blog', 'on' => 1], ['id' => 'map', 'on' => 1], ['id' => 'featured', 'on' => 1], ['id' => 'services', 'on' => 1], ['id' => 'beforeafter', 'on' => 1], ['id' => 'why', 'on' => 1], ['id' => 'inspiration', 'on' => 0], ['id' => 'cta', 'on' => 1]],
        ],
        'footer' => ['about' => 'An independent directory helping Ocala homeowners discover local landscaping, lawn care and tree service businesses.', 'copyright' => ''],
    ];
}
function theme() { static $t; if ($t === null) $t = array_replace_recursive(theme_defaults(), db_read('theme-settings', [])); return $t; }
function settings() {
    static $s;
    if ($s === null) {
        $d = ['general' => ['site_url' => '', 'email' => '', 'phone' => '', 'address' => '', 'facebook' => '', 'instagram' => '', 'youtube' => '', 'x' => '', 'ga_id' => '', 'gsc' => '', 'author' => 'Editorial Team'],
              'map' => ['lat' => 29.1872, 'lng' => -82.1401, 'zoom' => 11, 'height' => 620, 'tiles' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', 'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', 'maxzoom' => 19, 'marker' => '#173F32', 'layout' => 'split', 'sidebar' => 1, 'f_search' => 1, 'f_service' => 1, 'f_location' => 1, 'f_distance' => 1, 'radii' => '5,10,25,50']];
        $s = array_replace_recursive($d, db_read('settings', []));
    }
    return $s;
}
function seo_settings() {
    static $s;
    if ($s === null) $s = array_replace_recursive(['home' => ['title' => '', 'desc' => '', 'canonical' => '', 'og_title' => '', 'og_desc' => '', 'og_image' => '', 'robots' => 'index,follow'], 'default_og_image' => '', 'noindex_core' => [], 'noindex_blogcats' => [], 'robots_extra' => '', 'sitemap' => ['businesses' => 1, 'blog' => 1, 'pages' => 1, 'categories' => 1]], db_read('seo-settings', []));
    return $s;
}
function site_name() { return theme()['brand']['name']; }
function site_url() {
    $u = trim(settings()['general']['site_url']);
    if ($u !== '') return rtrim($u, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https://' : 'http://') . preg_replace('/[^A-Za-z0-9.:\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . BASE;
}
function abs_url($p = '') { return site_url() . '/' . ltrim($p, '/'); }
function stock($slot) { $f = 'uploads/stock/' . preg_replace('/[^a-z0-9-]/', '', strtolower((string)$slot)) . '.jpg'; return is_file(ROOT . '/' . $f) ? $f : ''; }
function biz_img($b) { if (!empty($b['image'])) return $b['image']; foreach (($b['services'] ?? []) as $s) { if ($x = stock('svc-' . $s)) return $x; } return stock('hero'); }
function post_img($p) { return !empty($p['image']) ? $p['image'] : stock('post-' . ($p['slug'] ?? '')); }
function biz_alt($b) { if (!empty($b['image'])) return $b['name'] . ' in Ocala, FL'; $s = biz_services($b); return ($s ? $s[0] : 'Landscaping') . ' – illustrative photo, not a project by this business'; }
function stock_credit() { // footer label for the fallback images in uploads/stock
    $f = ROOT . '/data/stock-credits.json';
    if (!is_file($f)) return '';
    $j = @json_decode((string)@file_get_contents($f), true);
    if (!is_array($j)) return '';
    if (!empty($j['_credit']) && is_string($j['_credit'])) return $j['_credit'];
    foreach ($j as $v) if (is_array($v) && !empty($v['photographer'])) return 'Stock photos: Pixabay';
    return '';
}
function media_url($p) { if ($p === '' || $p === null) return ''; return preg_match('~^(https?:)?//~', $p) ? $p : url($p); }
function nav_url($u) { return (preg_match('~^(https?:|mailto:|tel:|#|/)~', $u)) ? $u : url($u); }

/* ---------- SEO helpers ---------- */
function title_fit($t) { $full = $t . ' | ' . site_name(); return mb_strlen($full) <= 60 ? $full : $t; }
function svc_url($slug) { return url('services/' . $slug . '/'); }
function blog_cat_url($name) { return url('blog/category/' . slugify($name) . '/'); }
function blog_cat_by_slug($s) { foreach (blog_cats() as $c) if (slugify($c) === $s) return $c; return null; }
function blog_cat_intro($c) {
    $i = ['Landscaping Ideas' => 'Fresh landscaping ideas for Ocala and Central Florida yards: front yards, backyards, small spaces and curb appeal, with practical notes on what suits our sun, soil and storms.',
        'Lawn Care' => 'Lawn care advice for Central Florida: grass types, mowing height, watering, fertilizing and weed control for warm-season lawns.',
        'Garden Design' => 'Garden design guides for Florida: planting beds, raised beds, pollinator gardens and layouts that work in sandy soil and summer heat.',
        'Tree Care' => 'Tree care in Florida: when to trim, how to prepare trees for storm season and when a tree may need to come down.',
        'Florida-Friendly Landscaping' => 'Florida-Friendly Landscaping guides: save water, choose native and low-maintenance plants and manage stormwater in your yard.',
        'Outdoor Living' => 'Outdoor living ideas for Florida homes: patios, pergolas, shade, lighting and backyard layouts that stay comfortable in the heat.',
        'Plant Guides' => 'Plant guides for Ocala gardens: native and Florida-friendly plants, palms, shade plants and flowering choices that cope with our climate.',
        'Seasonal Landscaping' => 'Seasonal landscaping checklists for Central Florida: frost protection, hurricane season prep and what to do in each season.'];
    return $i[$c] ?? '';
}
function post_services($p) {
    $m = ['Landscaping Ideas' => ['landscape-design', 'landscape-installation'], 'Plant Guides' => ['landscape-installation', 'garden-maintenance'], 'Lawn Care' => ['lawn-maintenance', 'sod-installation', 'irrigation-systems'], 'Garden Design' => ['landscape-design', 'garden-maintenance'], 'Tree Care' => ['tree-trimming', 'tree-removal'], 'Outdoor Living' => ['outdoor-living', 'hardscaping'], 'Florida-Friendly Landscaping' => ['irrigation-systems', 'mulching', 'landscape-design'], 'Seasonal Landscaping' => ['yard-cleanup', 'tree-trimming', 'mulching']];
    $cm = cat_map(); $o = [];
    foreach (($m[$p['category']] ?? []) as $s) if (isset($cm[$s])) $o[] = $cm[$s];
    return $o;
}
function thin_business($b) { // too little real information to be worth indexing
    $n = 0;
    foreach (['phone', 'address', 'website', 'email'] as $k) if (!empty($b[$k])) $n++;
    if (mb_strlen((string)($b['description'] ?? '')) >= 250) $n++;
    if (!empty(array_filter($b['hours'] ?? []))) $n++;
    if (!empty($b['gallery']) || !empty($b['image'])) $n++;
    return $n < 3;
}
function core_noindex($k) { return in_array($k, seo_settings()['noindex_core'], true); }
function media_alt($path) { static $m = null; if ($m === null) { $m = []; foreach (db_read('media', []) as $x) if (!empty($x['alt'])) $m[$x['path']] = $x['alt']; } return $m[$path] ?? ''; }
function default_og() { return seo_settings()['default_og_image'] ?: 'assets/images/og-default.png'; }
function asset_min($p) { $m = preg_replace('/\.(css|js)$/', '.min.$1', $p); return (is_file(ROOT . '/assets/' . $m) && filemtime(ROOT . '/assets/' . $m) >= filemtime(ROOT . '/assets/' . $p)) ? asset($m) : asset($p); }

/* ---------- data accessors ---------- */
function categories() { return db_read('categories', []); }
function cat_map() { $m = []; foreach (categories() as $c) $m[$c['slug']] = $c; return $m; }
function all_businesses() { return db_read('businesses', []); }
function businesses() { $o = []; foreach (all_businesses() as $b) if (($b['status'] ?? '') === 'published') $o[] = $b; usort($o, function ($a, $b) { return strcasecmp($a['name'], $b['name']); }); return $o; }
function business($slug) { foreach (businesses() as $b) if ($b['slug'] === $slug) return $b; return null; }
function all_posts() { return db_read('blogs', []); }
function posts() {
    $o = [];
    foreach (all_posts() as $p) {
        $st = $p['status'] ?? 'draft';
        if ($st === 'published' || ($st === 'scheduled' && strtotime($p['date'] ?? 'now') <= time())) $o[] = $p;
    }
    usort($o, function ($a, $b) { return strcmp($b['date'], $a['date']); });
    return $o;
}
function post_by_slug($s) { foreach (posts() as $p) if ($p['slug'] === $s) return $p; return null; }
function blog_cats() { return ['Landscaping Ideas', 'Lawn Care', 'Garden Design', 'Tree Care', 'Florida-Friendly Landscaping', 'Outdoor Living', 'Plant Guides', 'Seasonal Landscaping']; }
function pages() { return db_read('pages', []); }
function page_by_slug($s) { foreach (pages() as $p) if ($p['slug'] === $s) return $p; return null; }
function reading_time($html) { return max(1, (int)ceil(str_word_count(strip_tags((string)$html)) / 220)); }

/* ---------- session / auth / csrf ---------- */
function sess() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    @ini_set('session.gc_maxlifetime', '7200');
    session_name('olsid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf() { sess(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }
function csrf_ok() { sess(); return isset($_POST['_csrf'], $_SESSION['csrf']) && is_string($_POST['_csrf']) && hash_equals($_SESSION['csrf'], $_POST['_csrf']); }
function is_admin() {
    sess();
    if (empty($_SESSION['uid'])) return false;
    if (time() - ($_SESSION['last'] ?? 0) > 7200) { $_SESSION = []; return false; }
    if (($_SESSION['ua'] ?? '') !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')) { $_SESSION = []; return false; }
    $_SESSION['last'] = time();
    return true;
}
function flash($m = null, $t = 'ok', $u = null) { sess(); if ($m !== null) { $_SESSION['flash'] = [$m, $t, $u]; return null; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

/* ---------- uploads ---------- */
function save_upload($file, $dir) {
    if (!isset($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return [false, 'Upload failed.'];
    if ($file['size'] > 6 * 1024 * 1024) return [false, 'File too large (max 6 MB).'];
    $info = @getimagesize($file['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($map[$info['mime']])) return [false, 'Only JPG, PNG, WebP or GIF images are allowed.'];
    $sub = preg_replace('/[^a-z]/', '', $dir);
    $d = UPLOADS . '/' . $sub;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $map[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $d . '/' . $name)) return [false, 'Could not save the file.'];
    $full = $d . '/' . $name;
    if (function_exists('imagewebp') && in_array($info['mime'], ['image/jpeg', 'image/png'], true)) { // optional WebP copies (needs GD)
        $im = $info['mime'] === 'image/png' ? @imagecreatefrompng($full) : @imagecreatefromjpeg($full);
        if ($im) {
            if ($info['mime'] === 'image/png') { imagepalettetotruecolor($im); imagealphablending($im, true); imagesavealpha($im, true); }
            $w = imagesx($im); $base = $d . '/' . preg_replace('~\.[a-z]+$~i', '', $name);
            foreach ([1600 => '', 800 => '-800'] as $max => $suf) {
                $c = $w > $max ? imagescale($im, $max) : $im;
                if ($c) @imagewebp($c, $base . $suf . '.webp', 82);
                if ($c && $c !== $im) imagedestroy($c);
            }
            imagedestroy($im);
        }
    }
    $media = db_read('media', []);
    $media[] = ['path' => 'uploads/' . $sub . '/' . $name, 'alt' => '', 'caption' => '', 'date' => date('c')];
    db_write('media', $media);
    return [true, 'uploads/' . $sub . '/' . $name];
}

/* ---------- theme output ---------- */
function font_list() { return ['head' => ['Cormorant Garamond', 'Playfair Display', 'Fraunces', 'Lora'], 'body' => ['Inter', 'DM Sans', 'Source Sans 3', 'Nunito Sans', 'Work Sans']]; }
function fonts_url() {
    $t = theme()['typography']; $fl = font_list();
    $h = in_array($t['heading'], $fl['head'], true) ? $t['heading'] : 'Cormorant Garamond';
    $b = in_array($t['body'], $fl['body'], true) ? $t['body'] : 'Inter';
    return 'https://fonts.googleapis.com/css2?family=' . str_replace(' ', '+', $h) . ':wght@400;500;600;700&family=' . str_replace(' ', '+', $b) . ':wght@400;500;600;700&display=swap';
}
function theme_css() {
    $t = theme(); $c = $t['colors']; $y = $t['typography']; $l = $t['layout']; $fl = font_list();
    $h = in_array($y['heading'], $fl['head'], true) ? $y['heading'] : 'Cormorant Garamond';
    $b = in_array($y['body'], $fl['body'], true) ? $y['body'] : 'Inter';
    $btn = ['pill' => '999px', 'rounded' => '10px', 'square' => '2px'][$l['button']] ?? '999px';
    $m = settings()['map'];
    return ':root{--forest:' . clean_hex($c['primary'], '#173F32') . ';--botanical:' . clean_hex($c['secondary'], '#244E3D') . ';--sage:' . clean_hex($c['accent'], '#A5B59A') . ';--cream:' . clean_hex($c['bg'], '#F7F5ED') . ';--white:' . clean_hex($c['bg2'], '#FCFBF7') . ';--earth:' . clean_hex($c['earth'], '#8B765D') . ';--ink:' . clean_hex($c['text'], '#252B27')
        . ';--fh:"' . $h . '",Georgia,serif;--fb:"' . $b . '",system-ui,sans-serif;--fs:' . (int)$y['base_size'] . 'px;--hw:' . (int)$y['heading_weight'] . ';--bw:' . (int)$y['body_weight']
        . ';--wrap:' . (int)$l['container'] . 'px;--sec:' . (int)$l['section_space'] . 'px;--r:' . (int)$l['radius'] . 'px;--btn:' . $btn . ';--map-h:' . (int)$m['height'] . 'px}';
}

/* ---------- SEO / schema / breadcrumbs ---------- */
$PAGE = [];
function seo_head() {
    global $PAGE;
    $g = settings()['general']; $seo = seo_settings(); $site = site_name();
    $title = $PAGE['title'] ?? $site; $desc = $PAGE['desc'] ?? theme()['brand']['tagline'];
    $canon = $PAGE['canonical'] ?? ''; $robots = $PAGE['robots'] ?? 'index,follow';
    $img = ($PAGE['image'] ?? '') ?: default_og();
    $img = $img ? (preg_match('~^https?:~', $img) ? $img : abs_url($img)) : '';
    $o = '<title>' . e($title) . '</title>' . "\n";
    if ($desc) $o .= '<meta name="description" content="' . e($desc) . '">' . "\n";
    if ($canon) $o .= '<link rel="canonical" href="' . e($canon) . '">' . "\n";
    $o .= '<meta name="robots" content="' . e($robots) . '">' . "\n";
    $o .= '<meta property="og:site_name" content="' . e($site) . '"><meta property="og:type" content="' . e($PAGE['og_type'] ?? 'website') . '"><meta property="og:title" content="' . e($PAGE['og_title'] ?? $title) . '"><meta property="og:description" content="' . e($PAGE['og_desc'] ?? $desc) . '">';
    if ($canon) $o .= '<meta property="og:url" content="' . e($canon) . '">';
    if ($img) $o .= '<meta property="og:image" content="' . e($img) . '">';
    $o .= '<meta property="og:locale" content="en_US"><meta name="twitter:card" content="' . ($img ? 'summary_large_image' : 'summary') . '"><meta name="twitter:title" content="' . e($PAGE['og_title'] ?? $title) . '"><meta name="twitter:description" content="' . e($PAGE['og_desc'] ?? $desc) . '">' . ($img ? '<meta name="twitter:image" content="' . e($img) . '">' : '') . "\n";
    if (preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $g['gsc'])) $o .= '<meta name="google-site-verification" content="' . e($g['gsc']) . '">' . "\n";
    $schema = $PAGE['schema'] ?? [];
    $schema[] = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $title, 'description' => $desc, 'url' => $canon ?: null, 'isPartOf' => ['@id' => abs_url('#website')]];
    if (!empty($PAGE['crumbs'])) {
        $items = []; $i = 1;
        foreach ($PAGE['crumbs'] as $c) $items[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $c[0], 'item' => abs_url($c[1])];
        $schema[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    foreach ($schema as $s) {
        $s = json_decode(json_encode($s), true); // drop nothing, normalise
        $s = array_filter_null($s);
        if (!$s) continue;
        $o .= '<script type="application/ld+json">' . json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>' . "\n";
    }
    return $o;
}
function array_filter_null($a) {
    foreach ($a as $k => $v) { if (is_array($v)) $a[$k] = array_filter_null($v); if ($a[$k] === null || $a[$k] === '' || $a[$k] === []) unset($a[$k]); }
    return $a;
}
function org_schema() {
    $g = settings()['general']; $sa = array_values(array_filter([$g['facebook'], $g['instagram'], $g['youtube'], $g['x']]));
    return ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => abs_url('#org'), 'name' => site_name(), 'url' => abs_url(''), 'logo' => theme()['brand']['logo'] ? abs_url(theme()['brand']['logo']) : null, 'email' => $g['email'] ?: null, 'telephone' => $g['phone'] ?: null, 'sameAs' => $sa];
}
function breadcrumbs() {
    global $PAGE; if (empty($PAGE['crumbs']) || count($PAGE['crumbs']) < 2) return '';
    $o = '<nav class="crumbs" aria-label="Breadcrumb"><ol>'; $n = count($PAGE['crumbs']);
    foreach ($PAGE['crumbs'] as $i => $c) $o .= '<li>' . ($i < $n - 1 ? '<a href="' . e(url($c[1])) . '">' . e($c[0]) . '</a>' : '<span aria-current="page">' . e($c[0]) . '</span>') . '</li>';
    return $o . '</ol></nav>';
}

/* ---------- view helpers ---------- */
function render($tpl, $vars = []) { extract($vars); ob_start(); include ROOT . '/templates/' . $tpl . '.php'; return ob_get_clean(); }
function img($path, $alt, $cls = '', $lazy = true) {
    if (!$path) return '<span class="noimg" role="img" aria-label="' . e($alt) . '"><svg viewBox="0 0 64 64" aria-hidden="true"><path d="M32 58C32 34 42 18 58 12c0 22-10 38-26 46z" fill="currentColor" opacity=".55"/><path d="M32 58C30 42 22 30 6 26c0 17 8 29 26 32z" fill="currentColor" opacity=".9"/></svg></span>';
    $alt = media_alt($path) ?: $alt;
    $src = media_url($path); $dim = '';
    if (!preg_match('~^(https?:)?//~', $path) && !preg_match('~\.svg$~i', $path)) {
        $f = ROOT . '/' . $path;
        if (is_file($f) && ($g = @getimagesize($f))) $dim = ' width="' . (int)$g[0] . '" height="' . (int)$g[1] . '"';
    }
    $tag = '<img' . ($cls ? ' class="' . e($cls) . '"' : '') . ' src="' . e($src) . '" alt="' . e($alt) . '"' . $dim . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . '>';
    if (preg_match('~^uploads/.+\.(jpe?g|png)$~i', $path)) {
        $base = preg_replace('~\.[a-z]+$~i', '', $path);
        if (is_file(ROOT . '/' . $base . '.webp')) {
            $set = (is_file(ROOT . '/' . $base . '-800.webp') ? e(url($base . '-800.webp')) . ' 800w, ' : '') . e(url($base . '.webp')) . ' 1600w';
            return '<picture><source type="image/webp" srcset="' . $set . '" sizes="(max-width:700px) 100vw, 800px">' . $tag . '</picture>';
        }
    }
    return $tag;
}
function icon($slug) {
    $i = ['landscape-design' => '<path d="M4 20l4-1 11-11-3-3L5 16z"/><path d="M14 6l3 3"/>', 'landscape-installation' => '<path d="M12 21v-9"/><path d="M12 12c0-4 3-6 7-6 0 4-3 6-7 6z"/><path d="M12 15c0-3-2-5-6-5 0 3 2 5 6 5z"/>', 'lawn-maintenance' => '<path d="M4 20c0-6 1-9 2-12M10 20V7M16 20c0-5 1-9 2-12M2 20h20"/>', 'garden-maintenance' => '<circle cx="12" cy="9" r="3"/><path d="M12 12v9M12 17c-3 0-5-1-6-3M12 17c3 0 5-1 6-3"/>', 'tree-trimming' => '<circle cx="12" cy="9" r="6"/><path d="M12 15v6M9 21h6"/>', 'tree-removal' => '<path d="M6 10h12v10H6zM6 10c0-3 3-4 6-4s6 1 6 4M9 14h6"/>', 'irrigation-systems' => '<path d="M12 3c4 5 6 8 6 11a6 6 0 0 1-12 0c0-3 2-6 6-11z"/>', 'sod-installation' => '<path d="M3 17h18M5 13h14M7 9h10"/>', 'hardscaping' => '<path d="M3 6h18v12H3zM3 12h18M9 6v6M15 12v6"/>', 'outdoor-living' => '<path d="M3 21h18M5 21V9h14v12M3 9l9-5 9 5"/>', 'mulching' => '<path d="M3 9l9-5 9 5-9 5zM3 14l9 5 9-5"/>', 'yard-cleanup' => '<path d="M5 21L17 5M14 4l6 4M4 18l4 3"/>'];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($i[$slug] ?? '<path d="M12 21c0-9 4-14 9-15-1 8-4 13-9 15zM12 21C9 14 6 11 3 10c1 6 4 9 9 11z"/>') . '</svg>';
}
function leaf_divider() { return '<div class="divider" aria-hidden="true"><svg viewBox="0 0 120 20" width="120" height="20" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M0 10h44M76 10h44"/><path d="M60 3c-6 3-6 11 0 14 6-3 6-11 0-14zM60 3v14"/></svg></div>'; }
function badge($b) {
    $v = $b['verification'] ?? 'unverified';
    $m = ['verified' => ['Verified', 'ok'], 'partial' => ['Partially verified', 'mid'], 'unverified' => ['Unverified', 'low']][$v] ?? ['Unverified', 'low'];
    return '<span class="vbadge ' . $m[1] . '" title="Verification status of the listing information">' . $m[0] . '</span>';
}
function idea_ctx() { $s = isset($_GET['idea']) && is_string($_GET['idea']) ? $_GET['idea'] : ''; return $s !== '' ? post_by_slug($s) : null; }
function biz_url($b) { return url($b['slug'] . '/'); }
function biz_services($b) { $m = cat_map(); $o = []; foreach (($b['services'] ?? []) as $s) if (isset($m[$s])) $o[] = $m[$s]['name']; return $o; }
function biz_card($b, $list = false) {
    $sv = biz_services($b); $addr = trim(($b['address'] ?? '') . ' ' . ($b['city'] ?? '')); $u = biz_url($b); if ($ix = idea_ctx()) $u .= '?idea=' . urlencode($ix['slug']);
    $o = '<article class="bcard reveal' . ($list ? ' bcard-list' : '') . '"><a class="bcard-img" href="' . e($u) . '" tabindex="-1" aria-hidden="true">' . img(biz_img($b), biz_alt($b)) . '</a><div class="bcard-body">';
    $o .= '<div class="bcard-top">' . badge($b) . (!empty($b['featured']) ? '<span class="vbadge feat">Featured</span>' : '') . '</div>';
    $o .= '<h3><a href="' . e($u) . '">' . e($b['name']) . '</a></h3>';
    $o .= '<p class="muted">' . e(excerpt($b['short'] ?? '', 130)) . '</p>';
    if ($sv) $o .= '<ul class="tags">' . implode('', array_map(function ($s) { return '<li>' . e($s) . '</li>'; }, array_slice($sv, 0, 4))) . '</ul>';
    $o .= '<ul class="meta">';
    $o .= '<li>' . ($addr !== '' ? e($addr) : 'Serving Ocala &amp; Marion County') . '</li>';
    if (!empty($b['phone'])) $o .= '<li><a href="tel:' . e(preg_replace('/[^0-9+]/', '', $b['phone'])) . '">' . e($b['phone']) . '</a></li>';
    if (!empty($b['website'])) $o .= '<li><a href="' . e($b['website']) . '" rel="noopener nofollow" target="_blank">Website</a></li>';
    $o .= '</ul><a class="btn btn-sm" href="' . e($u) . '">View Profile</a></div></article>';
    return $o;
}

