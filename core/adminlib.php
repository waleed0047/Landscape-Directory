<?php
function is_post() { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function aurl($p, $q = []) { return url('admin/') . '?' . http_build_query(array_merge(['p' => $p], $q)); }
function log_act($m) { $a = db_read('activity', []); array_unshift($a, ['t' => date('c'), 'm' => $m]); db_write('activity', array_slice($a, 0, 40)); }
function clean_path($p) {
    $p = trim((string)$p);
    if (preg_match('~^https?://~i', $p)) return clean_url($p);
    return (preg_match('~^(uploads|assets)/[A-Za-z0-9_./\-]+$~', $p) && strpos($p, '..') === false) ? $p : '';
}
function reserved_slugs() { $r = ['admin', 'api', 'blog', 'assets', 'uploads', 'data', 'core', 'templates', 'find-landscapers', 'landscaping-services', 'explore-the-map', 'landscaping-ideas', 'contact', 'submit-listing', 'sitemap', 'sitemap.xml', 'robots.txt', 'index.php']; foreach (pages() as $p) $r[] = $p['slug']; return $r; }
function unique_slug($want, $list, $id, $reserved = []) {
    $slug = $base = slugify($want); $n = 2;
    while (true) { $clash = in_array($slug, $reserved, true); foreach ($list as $x) if ($x['slug'] === $slug && $x['id'] !== $id) $clash = true; if (!$clash) return $slug; $slug = $base . '-' . $n++; }
}
function f_text($label, $name, $val = '', $o = []) {
    return '<label class="f">' . e($label) . '<input type="' . ($o['type'] ?? 'text') . '" name="' . e($name) . '" value="' . e($val) . '"' . (!empty($o['req']) ? ' required' : '') . ' ' . ($o['attr'] ?? '') . '>' . (!empty($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '') . '</label>';
}
function f_area($label, $name, $val = '', $rows = 4, $hint = '') { return '<label class="f">' . e($label) . '<textarea name="' . e($name) . '" rows="' . $rows . '">' . e($val) . '</textarea>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</label>'; }
function f_check($label, $name, $on) { return '<label class="chk"><input type="checkbox" name="' . e($name) . '" value="1"' . ($on ? ' checked' : '') . '> ' . e($label) . '</label>'; }
function f_sel($label, $name, $val, $opts) { $o = '<label class="f">' . e($label) . '<select name="' . e($name) . '">'; foreach ($opts as $k => $v) $o .= '<option value="' . e($k) . '"' . ((string)$k === (string)$val ? ' selected' : '') . '>' . e($v) . '</option>'; return $o . '</select></label>'; }
function f_img($label, $name, $val, $folder = 'media') {
    return '<div class="f imgf"><span>' . e($label) . '</span><div class="imgrow"><img class="prev" src="' . e($val ? media_url($val) : asset('images/placeholder.svg')) . '" alt=""><div><input type="text" name="' . e($name) . '" value="' . e($val) . '" list="media-list" placeholder="uploads/… or https://…"><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-up="' . e($folder) . '"><small>Choose a file to upload, or pick from the media library.</small></div></div></div>';
}
function f_rte($label, $name, $val) {
    return '<div class="f"><span>' . e($label) . '</span><div class="rte-wrap"><div class="rte-bar"><button type="button" data-c="bold"><b>B</b></button><button type="button" data-c="italic"><i>I</i></button><button type="button" data-c="formatBlock:h2">H2</button><button type="button" data-c="formatBlock:h3">H3</button><button type="button" data-c="formatBlock:p">P</button><button type="button" data-c="insertUnorderedList">• List</button><button type="button" data-c="insertOrderedList">1. List</button><button type="button" data-c="formatBlock:blockquote">Quote</button><button type="button" data-c="link">Link</button><button type="button" data-c="image">Image</button><button type="button" data-c="removeFormat">Clear</button></div><div class="rte" contenteditable="true">' . str_replace('{{url}}', url(''), $val) . '</div><textarea name="' . e($name) . '" hidden></textarea></div></div>';
}
function seo_fields($p, $s) {
    $s = array_merge(['title' => '', 'desc' => '', 'canonical' => '', 'og_title' => '', 'og_desc' => '', 'og_image' => '', 'robots' => 'index,follow'], (array)$s);
    return '<details class="grp"><summary>SEO &amp; social sharing</summary><div class="grid2">' . f_text('SEO title', $p . 'title', $s['title']) . f_text('Canonical URL', $p . 'canonical', $s['canonical'], ['hint' => 'Leave blank to use the default.']) . f_area('Meta description', $p . 'desc', $s['desc'], 3) . f_area('Open Graph description', $p . 'og_desc', $s['og_desc'], 3) . f_text('Open Graph title', $p . 'og_title', $s['og_title']) . f_img('Social sharing image', $p . 'og_image', $s['og_image'], 'media') . '</div></details>';
}
function seo_collect($p) {
    $r = isset($_POST[$p . 'index']) ? 'index,follow' : 'noindex,follow';
    return ['title' => mb_substr(post($p . 'title'), 0, 120), 'desc' => mb_substr(post($p . 'desc'), 0, 320), 'canonical' => clean_url(post($p . 'canonical')), 'og_title' => mb_substr(post($p . 'og_title'), 0, 120), 'og_desc' => mb_substr(post($p . 'og_desc'), 0, 320), 'og_image' => clean_path(post($p . 'og_image')), 'robots' => in_array($r, ['index,follow', 'noindex,follow', 'noindex,nofollow'], true) ? $r : 'index,follow'];
}
function index_switch($p, $seo, $note = '', $live = '') {
    $on = strpos(($seo['robots'] ?? 'index,follow'), 'noindex') === false;
    return '<div class="idxbox"><label class="chk big"><input type="checkbox" name="' . e($p) . 'index" value="1"' . ($on ? ' checked' : '') . '> <b>Show this page on Google</b></label><small>Untick to ask search engines not to list this page. Visitors can still open it.</small>' . ($note ? '<p class="idxnote">' . $note . '</p>' : '') . ($live ? '<a class="live" href="' . e($live) . '" target="_blank">View live page ↗</a>' : '') . '</div>';
}
function store_html($h) { // clean + turn site-relative links into a portable token
    $h = clean_html($h); $pre = preg_quote(url(''), '~') . (BASE === '' ? '(?!/)' : '');
    return preg_replace('~(src|href)="' . $pre . '~', '$1="{{url}}', $h);
}
function save_bar($label = 'Save', $back = '', $view = '') {
    return '<div class="savebar"><button class="btn">' . e($label) . '</button>' . ($view ? '<a class="btn btn-ghost" target="_blank" href="' . e($view) . '">View page ↗</a>' : '') . ($back ? '<a class="back" href="' . e($back) . '">Cancel</a>' : '') . '<span class="savehint">● Unsaved changes</span></div>';
}
function nav_editor($name, $label, $items) {
    $row = function ($l, $u) use ($name) { return '<div class="navrow"><input type="text" name="' . $name . '_l[]" value="' . e($l) . '" placeholder="Menu name"><input type="text" name="' . $name . '_u[]" value="' . e($u) . '" list="nav-links" placeholder="Link, e.g. blog/"><button type="button" data-mv="-1" title="Move up">↑</button><button type="button" data-mv="1" title="Move down">↓</button><button type="button" class="danger" data-rm title="Remove">✕</button></div>'; };
    $h = '<div class="f navbox"><span>' . e($label) . '</span><div class="navrows">';
    foreach ($items as $it) $h .= $row($it['label'], $it['url']);
    return $h . '</div><template>' . $row('', '') . '</template><p><button type="button" class="btn btn-sm btn-ghost" data-addnav>+ Add link</button></p></div>';
}
function parse_nav($name) {
    $o = []; $l = (array)($_POST[$name . '_l'] ?? []); $u = (array)($_POST[$name . '_u'] ?? []);
    foreach ($l as $i => $lab) { $lab = trim((string)$lab); $url = trim((string)($u[$i] ?? '')); if ($lab === '') continue; if (preg_match('~^(https?://|/|#|mailto:|tel:)~i', $url) || preg_match('~^[A-Za-z0-9_\-/.?=&#]*$~', $url)) $o[] = ['label' => mb_substr($lab, 0, 40), 'url' => $url]; }
    return $o;
}
function admin_out($title, $html) {
    $f = flash(); $m = db_read('media', []);
    $nav = ['dashboard' => 'Dashboard', 'businesses' => 'Businesses', 'blog' => 'Blog', 'categories' => 'Categories', 'pages' => 'Pages', 'theme' => 'Theme Customizer', 'map' => 'Map Settings', 'seo' => 'SEO & Google', 'media' => 'Media Library', 'inbox' => 'Inbox & Submissions', 'settings' => 'General Settings', 'backup' => 'Backup & Security'];
    $cur = get('p', 'dashboard'); $cur = str_replace('_edit', 's', $cur) === 'businesss' ? 'businesses' : $cur;
    if ($cur === 'blog_edit') $cur = 'blog';
    header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' – Admin</title><link rel="stylesheet" href="' . asset('css/admin.css') . '"></head><body class="admin"><aside class="side"><a class="brand" href="' . e(aurl('dashboard')) . '">' . e(site_name()) . '<small>Admin</small></a><nav>';
    foreach ($nav as $k => $v) echo '<a href="' . e(aurl($k)) . '"' . ($cur === $k ? ' class="on"' : '') . '>' . e($v) . '</a>';
    echo '</nav><a class="viewsite" href="' . e(url('')) . '" target="_blank">View site ↗</a><form method="post" action="' . e(aurl('logout')) . '">' . csrf_field() . '<button class="lo">Log out</button></form></aside><main class="main"><h1>' . e($title) . '</h1>';
    if ($f) echo '<div class="notice ' . ($f[1] === 'err' ? 'err' : 'ok') . '" role="status">' . e($f[0]) . (!empty($f[2]) ? ' <a href="' . e($f[2]) . '" target="_blank">View page ↗</a>' : '') . '</div>';
    echo $html . '<datalist id="media-list">'; foreach ($m as $x) echo '<option value="' . e($x['path']) . '">'; echo '</datalist></main><script>window.ADMIN={csrf:' . json_encode(csrf()) . ',up:' . json_encode(aurl('upload')) . ',ping:' . json_encode(aurl('ping')) . '}</script><script src="' . asset('js/admin.js') . '" defer></script></body></html>';
    exit;
}
