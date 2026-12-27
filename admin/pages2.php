<?php
function pg_upload() {
    header('Content-Type: application/json');
    if (!is_post() || !isset($_FILES['file'])) { echo json_encode(['ok' => false, 'msg' => 'No file']); exit; }
    $f = in_array(post('folder'), ['businesses', 'blogs', 'projects', 'branding', 'media'], true) ? post('folder') : 'media';
    list($ok, $r) = save_upload($_FILES['file'], $f);
    echo json_encode($ok ? ['ok' => true, 'path' => $r, 'url' => media_url($r)] : ['ok' => false, 'msg' => $r]); exit;
}

function pg_ping() { http_response_code(204); exit; }

function pg_categories() {
    $list = categories();
    if (is_post()) {
        $act = post('action'); $slug = post('slug');
        if ($act === 'delete') {
            foreach ($list as $i => $c) if ($c['slug'] === $slug) { array_splice($list, $i, 1); break; }
            $bs = all_businesses(); foreach ($bs as $i => $b) $bs[$i]['services'] = array_values(array_diff($b['services'] ?? [], [$slug])); db_write('businesses', $bs);
            log_act('Deleted category ' . $slug); flash('Category deleted and removed from businesses.');
        } else {
            $name = mb_substr(post('name'), 0, 80);
            if ($name === '') { flash('Name is required.', 'err'); redirect(aurl('categories')); }
            $faqs = []; foreach (lines(post('faqs')) as $ln) { $pp = explode('|', $ln, 2); if (count($pp) === 2 && trim($pp[0]) !== '') $faqs[] = ['q' => mb_substr(trim($pp[0]), 0, 200), 'a' => mb_substr(trim($pp[1]), 0, 600)]; }
            $row = ['noindex' => !isset($_POST['show']), 'intro' => mb_substr(post('intro'), 0, 1200), 'intro2' => mb_substr(post('intro2'), 0, 600), 'faqs' => $faqs, 'name' => $name, 'description' => mb_substr(post('description'), 0, 300), 'image' => clean_path(post('image')), 'seo_title' => mb_substr(post('seo_title'), 0, 120), 'seo_desc' => mb_substr(post('seo_desc'), 0, 300)];
            if ($act === 'add') { $row['slug'] = unique_slug($name, $list, '', []); $list[] = $row; }
            else foreach ($list as $i => $c) if ($c['slug'] === $slug) $list[$i] = array_merge($c, $row);
            log_act('Saved category ' . $name); flash('Category saved.');
        }
        db_write('categories', array_values($list)); redirect(aurl('categories'));
    }
    $form = function ($c, $act) { return '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($c['slug'] ?? '') . '">' . ($act === 'save' ? '<div class="idxbox"><label class="chk big"><input type="checkbox" name="show" value="1"' . (empty($c['noindex']) ? ' checked' : '') . '> <b>Show this service page on Google</b></label><small>Pages with no businesses are hidden automatically.</small></div>' : '<input type="hidden" name="show" value="1">') . '<div class="grid2">' . f_text('Name', 'name', $c['name'] ?? '', ['req' => 1]) . f_text('Description', 'description', $c['description'] ?? '') . '</div>' . f_img('Category image (optional)', 'image', $c['image'] ?? '', 'media') . f_area('Service page intro (paragraph 1, shown on /services/…)', 'intro', $c['intro'] ?? '', 4) . f_area('Intro paragraph 2', 'intro2', $c['intro2'] ?? '', 2) . f_area('FAQs (one per line: Question|Answer)', 'faqs', implode("\n", array_map(function ($f) { return $f['q'] . '|' . $f['a']; }, $c['faqs'] ?? [])), 4) . '<div class="grid2">' . f_text('SEO title', 'seo_title', $c['seo_title'] ?? '') . f_text('SEO description', 'seo_desc', $c['seo_desc'] ?? '') . '</div><p class="btnrow"><button class="btn" name="action" value="' . $act . '">' . ($act === 'add' ? 'Add category' : 'Save') . '</button>' . ($act === 'save' ? '<button class="danger" name="action" value="delete" onclick="return confirm(\'Delete this category?\')">Delete</button>' : '') . '</p></form>'; };
    $h = '<h2>Add category</h2>' . $form([], 'add') . '<h2>Existing categories</h2>';
    foreach ($list as $c) $h .= $form($c, 'save');
    admin_out('Business categories', $h);
}

function pg_pages() {
    $list = pages(); $slug = get('slug');
    if (is_post()) {
        $act = post('action');
        if ($act === 'delete') { foreach ($list as $i => $x) if ($x['slug'] === $slug) array_splice($list, $i, 1); db_write('pages', array_values($list)); flash('Page deleted.'); redirect(aurl('pages')); }
        $title = mb_substr(post('title'), 0, 120); if ($title === '') { flash('Title required.', 'err'); redirect($_SERVER['REQUEST_URI']); }
        $row = ['title' => $title, 'content' => store_html($_POST['content'] ?? ''), 'seo' => seo_collect('seo_')]; $found = false;
        foreach ($list as $i => $x) if ($x['slug'] === $slug) { $list[$i] = array_merge($x, $row); $found = true; }
        if (!$found) { $res = array_merge(reserved_slugs(), array_column(all_businesses(), 'slug')); $row['slug'] = slugify(post('newslug') ?: $title); if (in_array($row['slug'], $res, true)) { flash('That URL is reserved or already used.', 'err'); redirect($_SERVER['REQUEST_URI']); } $list[] = $row; $slug = $row['slug']; }
        db_write('pages', array_values($list)); log_act('Saved page ' . $title); flash('Page saved.'); redirect(aurl('pages', ['slug' => $slug]));
    }
    if ($slug !== '' || get('new')) {
        $p = page_by_slug($slug) ?: ['title' => '', 'content' => '', 'seo' => []];
        $h = '<form method="post" class="form-admin">' . csrf_field() . index_switch('seo_', $p['seo'] ?? [], '', !get('new') ? url($slug . '/') : '') . f_text('Title', 'title', $p['title'], ['req' => 1]) . (!get('new') ? '<p><small>URL: /' . e($slug) . '/</small></p>' : f_text('URL slug', 'newslug', '')) . f_rte('Content', 'content', $p['content']) . seo_fields('seo_', $p['seo'] ?? []) . (!get('new') ? '<p><button class="danger" name="action" value="delete" onclick="return confirm(\'Delete this page?\')">Delete this page</button></p>' : '') . save_bar('Save page', aurl('pages'), !get('new') ? url($slug . '/') : '') . '</form>';
        admin_out('Edit page', $h);
    }
    $h = '<p><a class="btn" href="' . e(aurl('pages', ['new' => 1])) . '">+ New page</a></p><table class="tbl"><tr><th>Page</th><th>URL</th><th></th></tr>';
    foreach ($list as $x) $h .= '<tr><td>' . e($x['title']) . '</td><td>/' . e($x['slug']) . '/</td><td class="act"><a href="' . e(aurl('pages', ['slug' => $x['slug']])) . '">Edit</a> <a href="' . e(url($x['slug'] . '/')) . '" target="_blank">View</a></td></tr>';
    admin_out('Pages', $h . '</table><p class="muted">The Contact page shows this content above its form.</p>');
}

function pg_theme() {
    $t = theme(); $nav = db_read('navigation', ['header' => [], 'footer' => []]);
    if (is_post()) {
        $d = theme_defaults(); $fl = font_list(); $n = [];
        $n['brand'] = ['name' => mb_substr(post('b_name', $d['brand']['name']), 0, 80), 'tagline' => mb_substr(post('b_tagline'), 0, 140), 'logo' => clean_path(post('b_logo')), 'favicon' => clean_path(post('b_favicon'))];
        $n['colors'] = []; foreach ($d['colors'] as $k => $v) $n['colors'][$k] = clean_hex(post('c_' . $k), $v);
        $n['typography'] = ['heading' => in_array(post('t_heading'), $fl['head'], true) ? post('t_heading') : $d['typography']['heading'], 'body' => in_array(post('t_body'), $fl['body'], true) ? post('t_body') : $d['typography']['body'], 'base_size' => clean_num(post('t_size'), 14, 22, 17), 'heading_weight' => (int)clean_num(post('t_hw'), 400, 700, 600), 'body_weight' => (int)clean_num(post('t_bw'), 400, 600, 400)];
        $n['layout'] = ['container' => (int)clean_num(post('l_container'), 960, 1600, 1200), 'section_space' => (int)clean_num(post('l_space'), 40, 180, 96), 'header' => in_array(post('l_header'), ['classic', 'centered'], true) ? post('l_header') : 'classic', 'footer_cols' => (int)clean_num(post('l_fcols'), 2, 4, 4), 'button' => in_array(post('l_button'), ['pill', 'rounded', 'square'], true) ? post('l_button') : 'pill', 'radius' => (int)clean_num(post('l_radius'), 0, 32, 14)];
        $secs = []; foreach ($d['home']['sections'] as $s) $secs[] = ['id' => $s['id'], 'on' => isset($_POST['sec_on'][$s['id']]) ? 1 : 0, 'o' => (float)($_POST['sec_o'][$s['id']] ?? 0)];
        usort($secs, function ($a, $b) { return $a['o'] <=> $b['o']; });
        $secs = array_map(function ($s) { return ['id' => $s['id'], 'on' => $s['on']]; }, $secs);
        $feat = array_values(array_intersect(array_column(businesses(), 'slug'), array_map('strval', (array)($_POST['featured'] ?? []))));
        $n['home'] = ['hero_title' => mb_substr(post('h_title'), 0, 160), 'hero_text' => mb_substr(post('h_text'), 0, 400), 'hero_image' => clean_path(post('h_image')), 'hero_cta' => mb_substr(post('h_cta'), 0, 60), 'cta_title' => mb_substr(post('h_ctat'), 0, 160), 'cta_text' => mb_substr(post('h_ctax'), 0, 300), 'cta_button' => mb_substr(post('h_ctab'), 0, 60), 'stats' => mb_substr(post('h_stats'), 0, 400), 'featured' => $feat, 'sections' => $secs];
        $n['footer'] = ['about' => mb_substr(post('f_about'), 0, 400), 'copyright' => mb_substr(post('f_copy'), 0, 120)];
        db_write('theme-settings', $n);
        $parse = function ($txt) { $o = []; foreach (lines($txt) as $ln) { $p = explode('|', $ln, 2); if (count($p) === 2 && trim($p[0]) !== '') { $u = trim($p[1]); if (preg_match('~^(https?://|/|#|mailto:|tel:)~i', $u) || preg_match('~^[A-Za-z0-9_\-/.?=&#]*$~', $u)) $o[] = ['label' => mb_substr(trim($p[0]), 0, 40), 'url' => $u]; } } return $o; };
        db_write('navigation', ['header' => parse_nav('nav_h'), 'footer' => parse_nav('nav_f')]);
        $g = db_read('settings', []); $g['general'] = array_merge($g['general'] ?? [], ['phone' => clean_phone(post('g_phone')), 'email' => clean_email(post('g_email')), 'address' => mb_substr(post('g_address'), 0, 200)]);
        foreach (['facebook', 'instagram', 'youtube', 'x'] as $k) $g['general'][$k] = clean_url(post('g_' . $k));
        db_write('settings', $g);
        log_act('Updated theme settings'); flash('Theme saved. Changes are live on the site.'); redirect(aurl('theme'));
    }
    $fl = font_list(); $c = $t['colors']; $ty = $t['typography']; $l = $t['layout']; $hm = $t['home']; $gen = settings()['general'];
    $nl = function ($arr) { return implode("\n", array_map(function ($x) { return $x['label'] . '|' . $x['url']; }, $arr)); };
    $h = '<form method="post" class="form-admin">' . csrf_field();
    $h .= '<details class="grp" open><summary>Branding</summary><div class="grid2">' . f_text('Website name', 'b_name', $t['brand']['name']) . f_text('Tagline', 'b_tagline', $t['brand']['tagline']) . '</div><div class="grid2">' . f_img('Logo', 'b_logo', $t['brand']['logo'], 'branding') . f_img('Favicon', 'b_favicon', $t['brand']['favicon'], 'branding') . '</div></details>';
    $h .= '<details class="grp"><summary>Colors</summary><div class="grid3">'; foreach (['primary' => 'Primary (forest)', 'secondary' => 'Secondary (botanical)', 'accent' => 'Accent (sage)', 'bg' => 'Background', 'bg2' => 'Light background', 'earth' => 'Earth accent', 'text' => 'Text'] as $k => $lab) $h .= f_text($lab, 'c_' . $k, $c[$k], ['type' => 'color']); $h .= '</div></details>';
    $h .= '<details class="grp"><summary>Typography</summary><div class="grid3">' . f_sel('Heading font', 't_heading', $ty['heading'], array_combine($fl['head'], $fl['head'])) . f_sel('Body font', 't_body', $ty['body'], array_combine($fl['body'], $fl['body'])) . f_text('Base font size (px)', 't_size', $ty['base_size'], ['type' => 'number', 'attr' => 'min="14" max="22"']) . f_sel('Heading weight', 't_hw', $ty['heading_weight'], [400 => 'Regular', 500 => 'Medium', 600 => 'Semibold', 700 => 'Bold']) . f_sel('Body weight', 't_bw', $ty['body_weight'], [400 => 'Regular', 500 => 'Medium']) . '</div></details>';
    $h .= '<details class="grp"><summary>Layout</summary><div class="grid3">' . f_text('Container width (px)', 'l_container', $l['container'], ['type' => 'number']) . f_text('Section spacing (px)', 'l_space', $l['section_space'], ['type' => 'number']) . f_text('Border radius (px)', 'l_radius', $l['radius'], ['type' => 'number']) . f_sel('Header layout', 'l_header', $l['header'], ['classic' => 'Classic (logo left)', 'centered' => 'Centered']) . f_sel('Footer columns', 'l_fcols', $l['footer_cols'], [2 => '2', 3 => '3', 4 => '4']) . f_sel('Button style', 'l_button', $l['button'], ['pill' => 'Pill', 'rounded' => 'Rounded', 'square' => 'Square']) . '</div></details>';
    $h .= '<details class="grp"><summary>Homepage</summary><div class="grid2">' . f_text('Hero heading', 'h_title', $hm['hero_title']) . f_text('Header / hero CTA text', 'h_cta', $hm['hero_cta']) . '</div>' . f_area('Hero description', 'h_text', $hm['hero_text'], 3) . f_img('Hero image', 'h_image', $hm['hero_image'], 'branding') . '<div class="grid2">' . f_text('Final CTA heading', 'h_ctat', $hm['cta_title']) . f_text('Final CTA button', 'h_ctab', $hm['cta_button']) . '</div>' . f_area('Final CTA text', 'h_ctax', $hm['cta_text'], 2) . f_area('Homepage statistics (one per line: Label|Number). Blank = automatic counts.', 'h_stats', $hm['stats'], 3) . '<div class="f"><span>Sections – visibility and order (lower number = higher up)</span><table class="tbl">';
    $names = ['hero' => 'Hero', 'map' => 'Interactive map', 'featured' => 'Featured businesses', 'services' => 'Services', 'beforeafter' => 'Before & After', 'why' => 'Why use this directory', 'inspiration' => 'Inspiration', 'blog' => 'Latest articles', 'cta' => 'Final CTA'];
    foreach ($hm['sections'] as $i => $s) $h .= '<tr><td>' . e($names[$s['id']] ?? $s['id']) . '</td><td><label class="chk"><input type="checkbox" name="sec_on[' . e($s['id']) . ']" value="1"' . (!empty($s['on']) ? ' checked' : '') . '> Show</label></td><td><input type="number" name="sec_o[' . e($s['id']) . ']" value="' . ($i + 1) . '" style="width:70px"></td></tr>';
    $h .= '</table></div><div class="f"><span>Featured businesses (none selected = automatic)</span><div class="checks">'; foreach (businesses() as $b) $h .= '<label class="chk"><input type="checkbox" name="featured[]" value="' . e($b['slug']) . '"' . (in_array($b['slug'], $hm['featured'], true) ? ' checked' : '') . '> ' . e($b['name']) . '</label>'; $h .= '</div></div></details>';
    $h .= '<details class="grp"><summary>Header, footer &amp; navigation</summary>' . nav_editor('nav_h', 'Header menu (top to bottom = left to right)', $nav['header']) . nav_editor('nav_f', 'Footer links', $nav['footer']) . '<datalist id="nav-links"><option value=""><option value="find-landscapers/"><option value="landscaping-services/"><option value="explore-the-map/"><option value="blog/"><option value="landscaping-ideas/"><option value="submit-listing/"><option value="about/"><option value="contact/"><option value="privacy-policy/"><option value="terms-and-conditions/"><option value="disclaimer/"><option value="sitemap/"></datalist>' . f_area('Footer description', 'f_about', $t['footer']['about'], 3) . f_text('Copyright holder name', 'f_copy', $t['footer']['copyright']) . '<div class="grid3">' . f_text('Contact phone', 'g_phone', $gen['phone']) . f_text('Contact email', 'g_email', $gen['email']) . f_text('Contact address', 'g_address', $gen['address']) . f_text('Facebook URL', 'g_facebook', $gen['facebook']) . f_text('Instagram URL', 'g_instagram', $gen['instagram']) . f_text('YouTube URL', 'g_youtube', $gen['youtube']) . f_text('X URL', 'g_x', $gen['x']) . '</div></details>';
    admin_out('Theme Customizer', $h . save_bar('Save theme', '', url('')) . '</form>');
}

function pg_map() {
    $s = settings();
    if (is_post()) {
        if (post('action') === 'apply_geo') {
            $bs = all_businesses(); $n = 0;
            foreach ((array)($_POST['geo'] ?? []) as $id => $g) { if (empty($g['ok']) || !is_numeric($g['lat'] ?? '') || !is_numeric($g['lng'] ?? '')) continue; foreach ($bs as $i => $b) if ($b['id'] === (string)$id && abs($g['lat']) <= 90 && abs($g['lng']) <= 180) { $bs[$i]['lat'] = round((float)$g['lat'], 6); $bs[$i]['lng'] = round((float)$g['lng'], 6); $bs[$i]['coord_source'] = 'OpenStreetMap Nominatim geocode of listed address (' . date('Y-m-d') . ')'; $n++; } }
            db_write('businesses', $bs); log_act("Applied coordinates to $n businesses"); flash("$n business coordinate(s) saved. Please spot-check them on the map."); redirect(aurl('map'));
        }
        $m = $s['map'];
        $m['lat'] = (float)clean_num(post('lat'), -90, 90, 29.1872); $m['lng'] = (float)clean_num(post('lng'), -180, 180, -82.1401); $m['zoom'] = (int)clean_num(post('zoom'), 3, 18, 11); $m['height'] = (int)clean_num(post('height'), 320, 1000, 620); $m['maxzoom'] = (int)clean_num(post('maxzoom'), 10, 19, 19);
        $tiles = post('tiles'); $m['tiles'] = preg_match('~^https://[A-Za-z0-9.\-{}/_]+\.(png|jpg|jpeg|webp)(\?[A-Za-z0-9=&_\-]*)?$~', $tiles) && strpos($tiles, '{z}') !== false ? $tiles : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $m['attribution'] = strip_tags(post('attribution'), '<a>'); $m['marker'] = clean_hex(post('marker'), '#173F32'); $m['layout'] = in_array(post('layout'), ['split', 'stacked'], true) ? post('layout') : 'split';
        foreach (['sidebar', 'f_search', 'f_service', 'f_location', 'f_distance'] as $k) $m[$k] = isset($_POST[$k]) ? 1 : 0;
        $m['radii'] = implode(',', array_filter(array_map('intval', explode(',', post('radii', '5,10,25,50')))));
        $g = db_read('settings', []); $g['map'] = $m; db_write('settings', $g); log_act('Updated map settings'); flash('Map settings saved.'); redirect(aurl('map'));
    }
    $m = $s['map'];
    $h = '<form method="post" class="form-admin">' . csrf_field() . '<div class="grid3">' . f_text('Default latitude', 'lat', $m['lat']) . f_text('Default longitude', 'lng', $m['lng']) . f_text('Default zoom (3–18)', 'zoom', $m['zoom'], ['type' => 'number']) . f_text('Map height (px)', 'height', $m['height'], ['type' => 'number']) . f_text('Max zoom', 'maxzoom', $m['maxzoom'], ['type' => 'number']) . f_text('Marker color', 'marker', $m['marker'], ['type' => 'color']) . f_sel('Map / list layout', 'layout', $m['layout'], ['split' => 'Side by side (list left, map right)', 'stacked' => 'Stacked']) . '</div>' . f_text('Tile URL', 'tiles', $m['tiles'], ['hint' => 'Default is the free OpenStreetMap tile server. Respect the OSM tile usage policy or use another free provider.']) . f_text('Attribution (HTML link allowed)', 'attribution', $m['attribution']) . f_text('Distance options in miles (comma separated)', 'radii', $m['radii']) . '<div class="checks">' . f_check('Show business list sidebar', 'sidebar', $m['sidebar']) . f_check('Name search', 'f_search', $m['f_search']) . f_check('Service filter', 'f_service', $m['f_service']) . f_check('Location filter', 'f_location', $m['f_location']) . f_check('Distance filter', 'f_distance', $m['f_distance']) . '</div>' . save_bar('Save map settings') . '</form>';
    $h .= '<h2>Find missing coordinates</h2><p class="muted">Looks up each address with OpenStreetMap Nominatim from your browser (about 1 lookup per second). Review each result, tick the ones that look right, then apply. Nothing is saved until you click Apply.</p><form method="post" id="geo-form">' . csrf_field() . '<input type="hidden" name="action" value="apply_geo"><table class="tbl" id="geo-table"><tr><th>Business</th><th>Address used</th><th>Result</th><th>Accept</th></tr>';
    foreach (all_businesses() as $b) if ((empty($b['lat']) || empty($b['lng']))) { $addr = trim(($b['address'] ?? '') . ', ' . ($b['city'] ?? '') . ', ' . ($b['state'] ?? '') . ' ' . ($b['zip'] ?? ''), ' ,'); $h .= '<tr data-id="' . e($b['id']) . '" data-q="' . e($b['address'] ? $addr : '') . '"><td>' . e($b['name']) . '</td><td>' . ($b['address'] ? e($addr) : '<em>No street address – cannot geocode</em>') . '</td><td class="res">—</td><td class="acc"></td></tr>'; }
    $h .= '</table><p class="btnrow"><button type="button" class="btn" id="geo-run">Start lookup</button> <button class="btn" id="geo-apply" disabled>Apply accepted coordinates</button> <small id="geo-status"></small></p></form>';
    admin_out('Map Settings', $h);
}

function set_idx($seo, $on) {
    $seo = (array)$seo; $cur = strpos($seo['robots'] ?? 'index,follow', 'noindex') === false;
    if ($on !== $cur) $seo['robots'] = $on ? 'index,follow' : 'noindex,follow';
    return $seo;
}
function pg_seo() {
    $s = seo_settings();
    $core = ['find-landscapers' => 'Find Landscapers (list)', 'landscaping-services' => 'Landscaping Services (list)', 'explore-the-map' => 'Explore the Map', 'blog' => 'Blog (main page)', 'landscaping-ideas' => 'Landscaping Ideas', 'submit-listing' => 'Submit a Listing', 'contact' => 'Contact'];
    if (is_post()) {
        $on = function ($g, $id) { return isset($_POST['idx'][$g][$id]); };
        $n = ['home' => seo_collect('h_'), 'default_og_image' => clean_path(post('default_og')), 'robots_extra' => mb_substr(post('robots_extra'), 0, 1000), 'sitemap' => [], 'noindex_core' => [], 'noindex_blogcats' => []];
        $n['robots_extra'] = implode("\n", array_filter(array_map('trim', explode("\n", preg_replace('/[^\x20-\x7E\n]/', '', $n['robots_extra'])))));
        foreach (['businesses', 'blog', 'pages', 'categories'] as $k) $n['sitemap'][$k] = isset($_POST['sm_' . $k]) ? 1 : 0;
        foreach ($core as $k => $l) if (!$on('core', $k)) $n['noindex_core'][] = $k;
        foreach (blog_cats() as $c) if (!$on('bcat', slugify($c))) $n['noindex_blogcats'][] = slugify($c);
        db_write('seo-settings', $n);
        $bs = all_businesses(); foreach ($bs as $i => $x) if ($x['status'] === 'published') $bs[$i]['seo'] = set_idx($x['seo'] ?? [], $on('biz', $x['id'])); db_write('businesses', $bs);
        $ps = all_posts(); foreach ($ps as $i => $x) if ($x['status'] !== 'draft') $ps[$i]['seo'] = set_idx($x['seo'] ?? [], $on('post', $x['id'])); db_write('blogs', $ps);
        $pg = pages(); foreach ($pg as $i => $x) $pg[$i]['seo'] = set_idx($x['seo'] ?? [], $on('page', $x['slug'])); db_write('pages', $pg);
        $cs = categories(); foreach ($cs as $i => $x) $cs[$i]['noindex'] = !$on('svc', $x['slug']); db_write('categories', $cs);
        log_act('Updated SEO and Google visibility'); flash('Saved ✓ SEO settings updated.'); redirect(aurl('seo'));
    }
    $row = function ($label, $url, $name, $shown, $auto = '') { return '<tr><td><b>' . e($label) . '</b><br><a href="' . e($url) . '" target="_blank"><small>' . e($url) . '</small></a></td><td>' . ($auto ? '<span class="vb auto" title="' . e($auto) . '">Auto-hidden</span> <small>' . e($auto) . '</small>' : ($shown ? '<span class="vb ok">On Google</span>' : '<span class="vb off">Hidden</span>')) . '</td><td><label class="chk"><input type="checkbox" name="' . e($name) . '" value="1"' . ($shown ? ' checked' : '') . '> Show</label></td></tr>'; };
    $isOn = function ($seo) { return strpos(((array)$seo)['robots'] ?? 'index,follow', 'noindex') === false; };
    $svcHas = function ($slug) { foreach (businesses() as $x) if (in_array($slug, $x['services'] ?? [], true)) return true; return false; };
    $t = '<table class="tbl idx"><tr><th>Page</th><th>Status</th><th>Show on Google</th></tr>';
    $t .= '<tr class="grp-row"><td colspan="3">Home &amp; main pages</td></tr>' . $row('Home page', url(''), 'h_index', $isOn($s['home']));
    foreach ($core as $k => $l) $t .= $row($l, url($k . '/'), 'idx[core][' . $k . ']', !core_noindex($k));
    $t .= '<tr class="grp-row"><td colspan="3">Service pages</td></tr>';
    foreach (categories() as $c) $t .= $row($c['name'], svc_url($c['slug']), 'idx[svc][' . $c['slug'] . ']', empty($c['noindex']), $svcHas($c['slug']) ? '' : 'No businesses listed yet');
    $t .= '<tr class="grp-row"><td colspan="3">Business profiles</td></tr>';
    foreach (businesses() as $x) $t .= $row($x['name'], biz_url($x), 'idx[biz][' . $x['id'] . ']', $isOn($x['seo'] ?? []), thin_business($x) ? 'Too little information' : '');
    $t .= '<tr class="grp-row"><td colspan="3">Blog</td></tr>';
    foreach (blog_cats() as $c) $t .= $row('Category: ' . $c, blog_cat_url($c), 'idx[bcat][' . slugify($c) . ']', !in_array(slugify($c), $s['noindex_blogcats'], true));
    foreach (all_posts() as $x) if ($x['status'] !== 'draft') $t .= $row($x['title'], url('blog/' . $x['slug'] . '/'), 'idx[post][' . $x['id'] . ']', $isOn($x['seo'] ?? []));
    $t .= '<tr class="grp-row"><td colspan="3">Other pages</td></tr>';
    foreach (pages() as $x) $t .= $row($x['title'], url($x['slug'] . '/'), 'idx[page][' . $x['slug'] . ']', $isOn($x['seo'] ?? []));
    $t .= '</table>';
    $h = '<form method="post" class="form-admin">' . csrf_field() . '<h2>Which pages appear on Google</h2><p class="muted">Tick the pages you want search engines to list. Hidden pages stay open for visitors and are removed from the sitemap. "Auto-hidden" pages are held back until they have enough real information.</p>' . $t
        . '<h2>Home page search listing</h2>' . seo_fields('h_', $s['home'])
        . '<h2>Site-wide</h2>' . f_img('Default social sharing image (used when a page has none)', 'default_og', $s['default_og_image'], 'media') . f_area('Extra robots.txt lines (added after the defaults)', 'robots_extra', $s['robots_extra'], 3, 'For example: Disallow: /some-path/') . '<div class="f"><span>XML sitemap includes</span><div class="checks">';
    foreach (['businesses' => 'Business profiles', 'blog' => 'Blog articles', 'pages' => 'Static pages', 'categories' => 'Service and blog category pages'] as $k => $l) $h .= f_check($l, 'sm_' . $k, !empty($s['sitemap'][$k]));
    $h .= '</div></div><p>Sitemap: <a href="' . e(url('sitemap.xml')) . '" target="_blank">' . e(abs_url('sitemap.xml')) . '</a> · <a href="' . e(url('robots.txt')) . '" target="_blank">robots.txt</a></p>' . save_bar('Save SEO settings') . '</form>';
    admin_out('SEO & Google', $h);
}

function pg_media() {
    $list = db_read('media', []);
    if (is_post()) {
        $act = post('action');
        if ($act === 'upload') { $n = 0; $files = $_FILES['files'] ?? null; if ($files && is_array($files['name'])) foreach ($files['name'] as $i => $nm) { $r = save_upload(['name' => $nm, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]], 'media'); if ($r[0]) $n++; else flash($r[1], 'err'); } if ($n) flash("$n image(s) uploaded."); redirect(aurl('media')); }
        $path = post('path'); $list = db_read('media', []);
        foreach ($list as $i => $m) if ($m['path'] === $path) {
            if ($act === 'delete') { $f = ROOT . '/' . $m['path']; if (strpos($m['path'], 'uploads/') === 0 && is_file($f)) @unlink($f); array_splice($list, $i, 1); flash('Image deleted. Pages still pointing to it will show a placeholder.'); }
            else { $list[$i]['alt'] = mb_substr(post('alt'), 0, 200); $list[$i]['caption'] = mb_substr(post('caption'), 0, 300); flash('Saved.'); }
            break;
        }
        db_write('media', array_values($list)); redirect(aurl('media'));
    }
    $h = '<form method="post" enctype="multipart/form-data" class="card">' . csrf_field() . '<input type="hidden" name="action" value="upload"><label class="f">Upload images (JPG, PNG, WebP, GIF – max 6 MB each)<input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" required></label><button class="btn">Upload</button></form><div class="mgrid">';
    foreach (array_reverse($list) as $m) $h .= '<form method="post" class="mitem">' . csrf_field() . '<input type="hidden" name="path" value="' . e($m['path']) . '"><img src="' . e(media_url($m['path'])) . '" alt="" loading="lazy"><code>' . e($m['path']) . '</code><input name="alt" placeholder="Alt text" value="' . e($m['alt']) . '"><input name="caption" placeholder="Caption" value="' . e($m['caption']) . '"><span><button class="btn btn-sm" name="action" value="save">Save</button> <button class="danger" name="action" value="delete" onclick="return confirm(\'Delete this image file?\')">Delete</button></span></form>';
    admin_out('Media Library', $h . '</div>' . (!$list ? '<p class="muted">No uploads yet.</p>' : ''));
}

function pg_inbox() {
    $inq = db_read('inquiries', []); $sub = db_read('submissions', []);
    if (is_post()) {
        $id = post('id'); $act = post('action');
        if ($act === 'del_inq') { $inq = array_values(array_filter($inq, function ($x) use ($id) { return $x['id'] !== $id; })); db_write('inquiries', $inq); }
        if ($act === 'del_sub') { $sub = array_values(array_filter($sub, function ($x) use ($id) { return $x['id'] !== $id; })); db_write('submissions', $sub); }
        if ($act === 'approve') {
            foreach ($sub as $i => $x) if ($x['id'] === $id) {
                $bs = all_businesses(); $b = biz_blank(); $b['name'] = $x['name']; $b['slug'] = unique_slug($x['name'], $bs, $b['id'], reserved_slugs()); $b['address'] = $x['address']; $b['city'] = $x['city'] ?: 'Ocala'; $b['phone'] = $x['phone']; $b['website'] = $x['website']; $b['description'] = $x['description']; $b['short'] = excerpt($x['description'], 200); $b['sources'] = 'Submitted via website form by ' . $x['contact_name'] . ' – not independently verified';
                $bs[] = $b; db_write('businesses', $bs); array_splice($sub, $i, 1); db_write('submissions', $sub); log_act('Created draft from submission: ' . $b['name']); flash('Draft business created (unverified). Review the services and details, then publish.'); redirect(aurl('business_edit', ['id' => $b['id']]));
            }
        }
        flash('Done.'); redirect(aurl('inbox'));
    }
    $h = '<h2>Listing submissions (' . count($sub) . ')</h2>';
    foreach (array_reverse($sub) as $x) $h .= '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="id" value="' . e($x['id']) . '"><b>' . e($x['name']) . '</b> <small>' . e(substr($x['date'], 0, 10)) . '</small><p>' . e($x['address'] . ' ' . $x['city']) . ' · ' . e($x['phone']) . ' · ' . e($x['website']) . '</p><p>' . e($x['services']) . '</p><p>' . e($x['description']) . '</p><small>From ' . e($x['contact_name']) . ' &lt;' . e($x['contact_email']) . '&gt;</small><p class="btnrow"><button class="btn btn-sm" name="action" value="approve">Create draft listing</button><button class="danger" name="action" value="del_sub" onclick="return confirm(\'Delete?\')">Delete</button></p></form>';
    $h .= '<h2>Inquiries (' . count($inq) . ')</h2>';
    foreach (array_reverse($inq) as $x) $h .= '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="id" value="' . e($x['id']) . '"><b>' . e($x['name']) . '</b> &lt;<a href="mailto:' . e($x['email']) . '">' . e($x['email']) . '</a>&gt; <small>' . e(substr($x['date'], 0, 16)) . ($x['business'] ? ' · about ' . e($x['business']) : '') . '</small><p>' . nl2br(e($x['message'])) . '</p><button class="danger" name="action" value="del_inq" onclick="return confirm(\'Delete?\')">Delete</button></form>';
    admin_out('Inbox & Submissions', $h);
}

function pg_settings() {
    $s = settings(); $g = $s['general'];
    if (is_post()) {
        $x = db_read('settings', []); $n = $g;
        $n['site_url'] = rtrim(clean_url(post('site_url')), '/'); $n['email'] = clean_email(post('email')); $n['phone'] = clean_phone(post('phone')); $n['address'] = mb_substr(post('address'), 0, 200); $n['author'] = mb_substr(post('author'), 0, 80);
        foreach (['facebook', 'instagram', 'youtube', 'x'] as $k) $n[$k] = clean_url(post($k));
        $ga = strtoupper(post('ga_id')); $n['ga_id'] = preg_match('/^G-[A-Z0-9]{4,15}$/', $ga) ? $ga : ''; $gsc = post('gsc'); $n['gsc'] = preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $gsc) ? $gsc : '';
        $x['general'] = $n; db_write('settings', $x);
        $t = db_read('theme-settings', theme_defaults()); $t['brand'] = array_merge(theme()['brand'], ['name' => mb_substr(post('site_name', site_name()), 0, 80)]); db_write('theme-settings', array_replace_recursive(theme(), $t));
        log_act('Updated general settings'); flash('Settings saved.'); redirect(aurl('settings'));
    }
    $h = '<form method="post" class="form-admin">' . csrf_field() . '<div class="grid2">' . f_text('Website name', 'site_name', site_name()) . f_text('Website URL', 'site_url', $g['site_url'], ['hint' => 'e.g. https://example.com – used in the sitemap, canonical URLs and schema.']) . f_text('Contact email', 'email', $g['email'], ['type' => 'email']) . f_text('Phone number', 'phone', $g['phone']) . f_text('Business address', 'address', $g['address']) . f_text('Default article author', 'author', $g['author']) . f_text('Facebook URL', 'facebook', $g['facebook']) . f_text('Instagram URL', 'instagram', $g['instagram']) . f_text('YouTube URL', 'youtube', $g['youtube']) . f_text('X URL', 'x', $g['x']) . f_text('Google Analytics measurement ID', 'ga_id', $g['ga_id'], ['hint' => 'Format G-XXXXXXXXXX. Leave blank to disable.']) . f_text('Search Console verification code', 'gsc', $g['gsc'], ['hint' => 'Only the content value of the verification meta tag.']) . '</div>' . save_bar('Save settings') . '</form>';
    admin_out('General Settings', $h);
}

function pg_backup() {
    $names = ['businesses', 'blogs', 'categories', 'pages', 'theme-settings', 'seo-settings', 'navigation', 'settings', 'media', 'inquiries', 'submissions'];
    if (is_post()) {
        $act = post('action');
        if ($act === 'download') { $b = ['_created' => date('c')]; foreach ($names as $n) $b[$n] = db_read($n, []); header('Content-Type: application/json'); header('Content-Disposition: attachment; filename="site-backup-' . date('Ymd-His') . '.json"'); echo json_encode($b, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
        if ($act === 'restore') {
            $f = $_FILES['bk'] ?? null; $d = ($f && $f['error'] === UPLOAD_ERR_OK && $f['size'] < 20 * 1024 * 1024) ? json_decode((string)file_get_contents($f['tmp_name']), true) : null;
            if (!is_array($d) || !isset($d['_created'])) { flash('That is not a valid backup file.', 'err'); redirect(aurl('backup')); }
            foreach ($names as $n) if (isset($d[$n]) && is_array($d[$n])) db_write($n, $d[$n]);
            log_act('Restored backup from ' . $d['_created']); flash('Backup restored. (The previous data was kept in data/backups.)'); redirect(aurl('backup'));
        }
        if ($act === 'password') {
            $users = db_read('users', []); $new = (string)($_POST['new'] ?? '');
            foreach ($users as $i => $u) if ($u['id'] === $_SESSION['uid']) {
                if (!password_verify((string)($_POST['current'] ?? ''), $u['hash'])) { flash('Current password is incorrect.', 'err'); redirect(aurl('backup')); }
                if (strlen($new) < 10 || $new !== (string)($_POST['new2'] ?? '')) { flash('New password must be 10+ characters and match the confirmation.', 'err'); redirect(aurl('backup')); }
                $users[$i]['hash'] = password_hash($new, PASSWORD_DEFAULT); db_write('users', $users); session_regenerate_id(true); log_act('Admin password changed'); flash('Password changed.'); redirect(aurl('backup'));
            }
        }
        redirect(aurl('backup'));
    }
    $bk = glob(DATA . '/backups/*.json'); $h = '<div class="grid2"><div class="card"><h2>Download backup</h2><p class="muted">One JSON file with all site content and settings.</p><form method="post">' . csrf_field() . '<button class="btn" name="action" value="download">Download backup</button></form></div><div class="card"><h2>Restore backup</h2><form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="file" name="bk" accept="application/json,.json" required><p class="muted">Replaces current content with the file\'s content. Uploaded images are not part of the JSON backup – copy the uploads/ folder separately.</p><button class="btn" name="action" value="restore" onclick="return confirm(\'Replace current data with this backup?\')">Restore</button></form></div></div>';
    $h .= '<div class="card"><h2>Change admin password</h2><form method="post" class="grid3">' . csrf_field() . f_text('Current password', 'current', '', ['type' => 'password']) . f_text('New password (10+ chars)', 'new', '', ['type' => 'password']) . f_text('Repeat new password', 'new2', '', ['type' => 'password']) . '<p><button class="btn" name="action" value="password">Change password</button></p></form></div>';
    $h .= '<div class="card"><h2>Security status</h2><ul class="plain"><li>Login lockout: 5 failed attempts → 15-minute lock</li><li>CSRF tokens on every form, session timeout after 2 hours idle</li><li>Automatic file backups kept in data/backups (' . count($bk ?: []) . ' files, newest 15 per dataset)</li><li>Check that <code>data/</code> returns 403 in your browser: <a href="' . e(url('data/businesses.json')) . '" target="_blank">test link</a></li></ul></div>';
    admin_out('Backup & Security', $h);
}
