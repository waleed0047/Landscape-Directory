<?php
require __DIR__ . '/pages2.php';

function pg_dashboard() {
    $b = all_businesses(); $pub = count(array_filter($b, function ($x) { return $x['status'] === 'published'; })); $nocoord = count(array_filter($b, function ($x) { return $x['status'] === 'published' && (empty($x['lat']) || empty($x['lng'])); }));
    $stat = function ($n, $l, $u) { return '<a class="stat" href="' . e($u) . '"><b>' . $n . '</b><span>' . e($l) . '</span></a>'; };
    $h = '<div class="stats">' . $stat(count($b), 'Total businesses', aurl('businesses')) . $stat($pub, 'Published', aurl('businesses', ['status' => 'published'])) . $stat(count($b) - $pub, 'Drafts', aurl('businesses', ['status' => 'draft'])) . $stat(count(all_posts()), 'Blog posts', aurl('blog')) . $stat(count(categories()), 'Categories', aurl('categories')) . $stat(count(db_read('inquiries', [])) + count(db_read('submissions', [])), 'Inbox items', aurl('inbox')) . '</div>';
    if ($nocoord) $h .= '<div class="notice warn">' . $nocoord . ' published business(es) have no map coordinates and will not appear on the map. <a href="' . e(aurl('map')) . '">Find coordinates →</a></div>';
    $g = settings()['general']; $pb = array_filter($b, function ($x) { return $x['status'] === 'published'; }); $chk = [];
    if (trim($g['site_url']) === '') $chk[] = ['Set your Website URL (needed for canonicals, sitemap, schema)', aurl('settings')];
    if (!$g['phone'] && !$g['email']) $chk[] = ['Add the site contact phone / email', aurl('settings')];
    if (!$g['ga_id'] && !$g['gsc']) $chk[] = ['Add Search Console verification (and Analytics ID if used), then submit sitemap.xml after launch', aurl('settings')];
    $nimg = count(array_filter($pb, function ($x) { return empty($x['image']); })); if ($nimg) $chk[] = [$nimg . ' published business(es) have no photo', aurl('businesses')];
    $nthin = count(array_filter($pb, 'thin_business')); if ($nthin) $chk[] = [$nthin . ' business profile(s) have too little information and are set to noindex until completed', aurl('businesses')];
    $pimg = count(array_filter(all_posts(), function ($x) { return empty($x['image']); })); if ($pimg) $chk[] = [$pimg . ' article(s) have no featured image', aurl('blog')];
    $emptyc = array_filter(blog_cats(), function ($c) { foreach (posts() as $p) if ($p['category'] === $c) return false; return true; }); if ($emptyc) $chk[] = [count($emptyc) . ' blog categories have no article (' . implode(', ', $emptyc) . ')', aurl('blog_edit')];
    $h .= '<div class="card"><h2>SEO checklist</h2>' . ($chk ? '<ul class="plain">' . implode('', array_map(function ($c) { return '<li>⚠ <a href="' . e($c[1]) . '">' . e($c[0]) . '</a></li>'; }, $chk)) . '</ul>' : '<p>All basic checks passed.</p>') . '</div>';
    $h .= '<div class="grid2"><div class="card"><h2>Quick actions</h2><p class="btnrow"><a class="btn" href="' . e(aurl('business_edit')) . '">Add business</a> <a class="btn" href="' . e(aurl('blog_edit')) . '">New article</a> <a class="btn" href="' . e(aurl('theme')) . '">Customize theme</a> <a class="btn" href="' . e(aurl('media')) . '">Upload media</a></p></div><div class="card"><h2>Recent activity</h2><ul class="plain">';
    foreach (array_slice(db_read('activity', []), 0, 8) as $a) $h .= '<li><small>' . e(date('M j, g:ia', strtotime($a['t']))) . '</small> ' . e($a['m']) . '</li>';
    admin_out('Dashboard', $h . '</ul></div></div>');
}

function biz_blank() { return ['id' => bin2hex(random_bytes(5)), 'slug' => '', 'name' => '', 'status' => 'draft', 'featured' => false, 'short' => '', 'description' => '', 'services' => [], 'address' => '', 'city' => 'Ocala', 'state' => 'FL', 'zip' => '', 'lat' => null, 'lng' => null, 'coord_source' => '', 'phone' => '', 'email' => '', 'website' => '', 'hours' => [], 'service_areas' => [], 'social' => [], 'image' => '', 'gallery' => [], 'projects' => [], 'verification' => 'unverified', 'sources' => '', 'seo' => [], 'created' => date('c'), 'updated' => date('c')]; }

function pg_businesses() {
    $list = all_businesses();
    if (is_post()) {
        $id = post('id'); $act = post('action');
        foreach ($list as $i => $x) if ($x['id'] === $id) {
            if ($act === 'toggle') { $list[$i]['status'] = $x['status'] === 'published' ? 'draft' : 'published'; $list[$i]['updated'] = date('c'); log_act(($list[$i]['status'] === 'published' ? 'Published ' : 'Unpublished ') . $x['name']); }
            if ($act === 'delete') { log_act('Deleted business ' . $x['name']); array_splice($list, $i, 1); }
            break;
        }
        db_write('businesses', array_values($list)); flash('Saved.'); redirect(aurl('businesses'));
    }
    $q = get('q'); $st = get('status');
    $rows = array_filter($list, function ($x) use ($q, $st) { return ($q === '' || stripos($x['name'], $q) !== false) && ($st === '' || $x['status'] === $st); });
    $h = '<form class="bar" method="get"><input type="hidden" name="p" value="businesses"><input type="search" name="q" value="' . e($q) . '" placeholder="Search businesses"><select name="status"><option value="">All statuses</option><option value="published"' . ($st === 'published' ? ' selected' : '') . '>Published</option><option value="draft"' . ($st === 'draft' ? ' selected' : '') . '>Draft</option></select><button class="btn">Filter</button><a class="btn" href="' . e(aurl('business_edit')) . '">+ Add business</a></form>';
    $h .= '<table class="tbl"><tr><th>Name</th><th>Status</th><th>Data</th><th>Map</th><th></th></tr>';
    foreach ($rows as $x) {
        $h .= '<tr><td><b>' . e($x['name']) . '</b><br><small>/' . e($x['slug']) . '/</small></td><td>' . e($x['status']) . '</td><td>' . e($x['verification']) . '</td><td>' . (!empty($x['lat']) && !empty($x['lng']) ? '✔' : '—') . '</td><td class="act"><a href="' . e(aurl('business_edit', ['id' => $x['id']])) . '">Edit</a>' . ($x['status'] === 'published' ? ' <a href="' . e(url($x['slug'] . '/')) . '" target="_blank">View</a>' : '')
            . '<form method="post" class="inl">' . csrf_field() . '<input type="hidden" name="id" value="' . e($x['id']) . '"><button name="action" value="toggle">' . ($x['status'] === 'published' ? 'Unpublish' : 'Publish') . '</button><button name="action" value="delete" class="danger" onclick="return confirm(\'Delete this business permanently? A backup of the data file is kept.\')">Delete</button></form></td></tr>';
    }
    admin_out('Businesses', $h . '</table>' . (!$rows ? '<p class="muted">No businesses found.</p>' : ''));
}

function pg_business_edit() {
    $list = all_businesses(); $id = get('id'); $b = null; $idx = null;
    foreach ($list as $i => $x) if ($x['id'] === $id) { $b = $x; $idx = $i; }
    $new = !$b; if ($new) $b = biz_blank();
    $b = array_merge(biz_blank(), $b);
    if (is_post()) {
        $n = $b;
        $n['name'] = mb_substr(post('name'), 0, 150);
        $want = post('slug') ?: $n['name'];
        $n['slug'] = unique_slug($want, $list, $n['id'], reserved_slugs());
        $slugNote = ($want !== '' && slugify($want) !== $n['slug']) ? ' That web address was already in use, so it was saved as /' . $n['slug'] . '/.' : '';
        $olds = $b['old_slugs'] ?? [];
        if (!$new && $b['slug'] !== '' && $b['slug'] !== $n['slug']) $olds[] = $b['slug'];
        $n['old_slugs'] = array_values(array_diff(array_unique($olds), [$n['slug']]));
        $n['status'] = post('status') === 'published' ? 'published' : 'draft';
        $n['featured'] = isset($_POST['featured']);
        $n['short'] = mb_substr(post('short'), 0, 300); $n['description'] = mb_substr(post('description'), 0, 8000);
        $n['services'] = array_values(array_intersect(array_keys(cat_map()), array_map('strval', (array)($_POST['services'] ?? []))));
        foreach (['address', 'city', 'state', 'zip'] as $k) $n[$k] = mb_substr(post($k), 0, 120);
        $n['phone'] = clean_phone(post('phone')); $n['email'] = clean_email(post('email')); $n['website'] = clean_url(post('website'));
        $lat = post('lat'); $lng = post('lng');
        if (is_numeric($lat) && is_numeric($lng) && abs($lat) <= 90 && abs($lng) <= 180) { $n['lat'] = round((float)$lat, 6); $n['lng'] = round((float)$lng, 6); $n['coord_source'] = mb_substr(post('coord_source'), 0, 120); } else { $n['lat'] = null; $n['lng'] = null; $n['coord_source'] = ''; }
        $n['hours'] = []; foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $d) $n['hours'][$d] = mb_substr(post('h_' . $d), 0, 60);
        $n['service_areas'] = array_values(array_filter(array_map('trim', explode(',', post('areas')))));
        $n['social'] = []; foreach (['facebook', 'instagram', 'youtube', 'x', 'linkedin'] as $k) $n['social'][$k] = clean_url(post('soc_' . $k));
        $n['image'] = clean_path(post('image'));
        $n['gallery'] = array_values(array_filter(array_map('clean_path', lines(post('gallery')))));
        $n['projects'] = [];
        foreach ((array)($_POST['proj'] ?? []) as $pr) { if (!is_array($pr) || trim((string)($pr['title'] ?? '')) === '') continue; $n['projects'][] = ['title' => mb_substr(trim($pr['title']), 0, 150), 'category' => mb_substr(trim((string)($pr['category'] ?? '')), 0, 80), 'description' => mb_substr(trim((string)($pr['description'] ?? '')), 0, 600), 'before' => clean_path($pr['before'] ?? ''), 'after' => clean_path($pr['after'] ?? '')]; }
        $v = post('verification'); $n['verification'] = in_array($v, ['verified', 'partial', 'unverified'], true) ? $v : 'unverified';
        $n['sources'] = mb_substr(post('sources'), 0, 500); $n['seo'] = seo_collect('seo_'); $n['updated'] = date('c');
        if ($n['name'] === '') { flash('Business name is required. Nothing was saved, your other entries are still here.', 'err'); $b = array_merge($b, $n); }
        else {
            if ($new) $list[] = $n; else $list[$idx] = $n;
            db_write('businesses', array_values($list)); log_act(($new ? 'Added ' : 'Updated ') . $n['name']); flash('Saved ✓' . $slugNote, 'ok', $n['status'] === 'published' ? biz_url($n) : null);
            redirect(aurl('business_edit', ['id' => $n['id']]));
        }
    }
    $thinNote = (!$new && thin_business($b)) ? 'Note: this profile has too little information, so it stays hidden from Google until you add at least 3 of: phone, address, website, email, hours, photo, or a longer description.' : '';
    $h = '<form method="post" class="form-admin" id="bizform">' . csrf_field() . index_switch('seo_', $b['seo'] ?? [], $thinNote, ($b['status'] === 'published' && !$new) ? url($b['slug'] . '/') : '');
    $h .= '<details class="grp" open><summary>Basics</summary><div class="grid2">' . f_text('Business name', 'name', $b['name'], ['req' => 1]) . f_text('URL slug', 'slug', $b['slug'], ['hint' => 'Page address: /your-slug/ (auto if blank)']) . f_sel('Status', 'status', $b['status'], ['draft' => 'Draft', 'published' => 'Published']) . f_check('Featured business', 'featured', !empty($b['featured'])) . '</div>' . f_area('Short description (shown on cards)', 'short', $b['short'], 2) . f_area('Full description', 'description', $b['description'], 7, 'Only include statements you can support.') . '<div class="f"><span>Services offered</span><div class="checks">';
    foreach (categories() as $c) $h .= f_check($c['name'], 'services[]', in_array($c['slug'], $b['services'], true)) ;
    $h = str_replace('name="services[]" value="1"', 'name="services[]" value="%S%"', $h);
    // inject slug values for service checkboxes
    $i = 0; $cats = categories(); $h = preg_replace_callback('/%S%/', function () use (&$i, $cats) { return e($cats[$i++]['slug']); }, $h);
    $h .= '</div></div></details>';
    $h .= '<details class="grp" open><summary>Contact &amp; location</summary><div class="grid2">' . f_text('Street address', 'address', $b['address']) . f_text('City', 'city', $b['city']) . f_text('State', 'state', $b['state']) . f_text('ZIP', 'zip', $b['zip']) . f_text('Phone', 'phone', $b['phone']) . f_text('Email', 'email', $b['email'], ['type' => 'email']) . f_text('Website', 'website', $b['website']) . f_text('Service areas (comma separated)', 'areas', implode(', ', $b['service_areas'])) . '</div>';
    $h .= '<div class="grid3">' . f_text('Latitude', 'lat', (string)($b['lat'] ?? ''), ['attr' => 'inputmode="decimal"']) . f_text('Longitude', 'lng', (string)($b['lng'] ?? ''), ['attr' => 'inputmode="decimal"']) . f_text('Coordinate source', 'coord_source', $b['coord_source']) . '</div><p><button type="button" class="btn btn-sm" id="geo-one">Find coordinates from address (OpenStreetMap)</button> <small id="geo-msg"></small></p><small>Coordinates are never guessed. Check the result on a map before saving.</small></details>';
    $h .= '<details class="grp"><summary>Business hours</summary><div class="grid3">'; foreach (['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'] as $k => $l) $h .= f_text($l, 'h_' . $k, $b['hours'][$k] ?? '', ['hint' => 'e.g. 8:00 AM – 5:00 PM or Closed']); $h .= '</div></details>';
    $h .= '<details class="grp"><summary>Social links</summary><div class="grid3">'; foreach (['facebook', 'instagram', 'youtube', 'x', 'linkedin'] as $k) $h .= f_text(ucfirst($k), 'soc_' . $k, $b['social'][$k] ?? ''); $h .= '</div></details>';
    $h .= '<details class="grp"><summary>Images, gallery &amp; before/after projects</summary>' . f_img('Main / cover image', 'image', $b['image'], 'businesses') . f_area('Gallery images (one path or URL per line)', 'gallery', implode("\n", $b['gallery']), 5, 'Upload in the Media Library, then paste the path. Use only photos you have permission to publish.') . '<div id="proj-list">';
    foreach ($b['projects'] ?: [] as $i => $pr) $h .= proj_row($i, $pr);
    $h .= '</div><p><button type="button" class="btn btn-sm" id="proj-add">+ Add before/after project</button></p><template id="proj-tpl">' . proj_row('__i__', []) . '</template></details>';
    $h .= '<details class="grp" open><summary>Verification</summary><div class="grid2">' . f_sel('Data status', 'verification', $b['verification'], ['unverified' => 'Unverified', 'partial' => 'Partially verified', 'verified' => 'Verified']) . f_text('Sources checked', 'sources', $b['sources'], ['hint' => 'Where this information was confirmed.']) . '</div></details>';
    $h .= seo_fields('seo_', $b['seo']) . save_bar('Save business', aurl('businesses'), (!$new && $b['status'] === 'published') ? biz_url($b) : '') . '</form>';
    admin_out($new ? 'Add business' : 'Edit business', $h);
}
function proj_row($i, $pr) {
    $pr = array_merge(['title' => '', 'category' => '', 'description' => '', 'before' => '', 'after' => ''], $pr);
    return '<div class="proj-row"><div class="grid2">' . f_text('Project title', "proj[$i][title]", $pr['title']) . f_text('Category', "proj[$i][category]", $pr['category']) . '</div>' . f_area('Description', "proj[$i][description]", $pr['description'], 2) . '<div class="grid2">' . f_img('Before image', "proj[$i][before]", $pr['before'], 'projects') . f_img('After image', "proj[$i][after]", $pr['after'], 'projects') . '</div><button type="button" class="danger proj-del">Remove project</button></div>';
}

function pg_blog() {
    $list = all_posts();
    if (is_post()) { $id = post('id'); foreach ($list as $i => $x) if ($x['id'] === $id) { log_act('Deleted article ' . $x['title']); array_splice($list, $i, 1); break; } db_write('blogs', array_values($list)); flash('Article deleted.'); redirect(aurl('blog')); }
    usort($list, function ($a, $b) { return strcmp($b['date'], $a['date']); });
    $h = '<p><a class="btn" href="' . e(aurl('blog_edit')) . '">+ New article</a></p><table class="tbl"><tr><th>Title</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr>';
    foreach ($list as $x) $h .= '<tr><td><b>' . e($x['title']) . '</b><br><small>/blog/' . e($x['slug']) . '/</small></td><td>' . e($x['category']) . '</td><td>' . e($x['status']) . '</td><td>' . e(substr($x['date'], 0, 10)) . '</td><td class="act"><a href="' . e(aurl('blog_edit', ['id' => $x['id']])) . '">Edit</a> <a href="' . e(url('blog/' . $x['slug'] . '/')) . '" target="_blank">View</a><form method="post" class="inl">' . csrf_field() . '<input type="hidden" name="id" value="' . e($x['id']) . '"><button class="danger" onclick="return confirm(\'Delete this article?\')">Delete</button></form></td></tr>';
    admin_out('Blog', $h . '</table>');
}
function pg_blog_edit() {
    $list = all_posts(); $id = get('id'); $p = null; $idx = null;
    foreach ($list as $i => $x) if ($x['id'] === $id) { $p = $x; $idx = $i; }
    $new = !$p;
    $p = array_merge(['id' => bin2hex(random_bytes(5)), 'slug' => '', 'title' => '', 'status' => 'draft', 'date' => date('Y-m-d\TH:i'), 'updated' => '', 'category' => 'Landscaping Ideas', 'tags' => [], 'excerpt' => '', 'content' => '', 'image' => '', 'author' => '', 'seo' => []], $p ?: []);
    if (is_post()) {
        $n = $p; $n['title'] = mb_substr(post('title'), 0, 160);
        $want = post('slug') ?: $n['title'];
        $n['slug'] = unique_slug($want, $list, $n['id']);
        $slugNote = ($want !== '' && slugify($want) !== $n['slug']) ? ' That web address was already in use, so it was saved as /' . $n['slug'] . '/.' : '';
        $olds = $p['old_slugs'] ?? [];
        if (!$new && $p['slug'] !== '' && $p['slug'] !== $n['slug']) $olds[] = $p['slug'];
        $n['old_slugs'] = array_values(array_diff(array_unique($olds), [$n['slug']]));
        $st = post('status'); $n['status'] = in_array($st, ['draft', 'published', 'scheduled'], true) ? $st : 'draft';
        $d = strtotime(post('date')); $n['date'] = date('Y-m-d\TH:i', $d ?: time());
        if (!$new) $n['updated'] = date('Y-m-d\TH:i');
        $c = post('category'); $n['category'] = in_array($c, blog_cats(), true) ? $c : blog_cats()[0];
        $n['tags'] = array_values(array_filter(array_map(function ($t) { return mb_substr(trim($t), 0, 40); }, explode(',', post('tags')))));
        $n['excerpt'] = mb_substr(post('excerpt'), 0, 400); $n['content'] = store_html($_POST['content'] ?? ''); $n['image'] = clean_path(post('image')); $n['author'] = mb_substr(post('author'), 0, 80); $n['seo'] = seo_collect('seo_');
        if ($n['title'] === '') { flash('Title is required. Nothing was saved, your text is still here.', 'err'); $p = array_merge($p, $n); }
        else {
            if ($new) $list[] = $n; else $list[$idx] = $n;
            db_write('blogs', array_values($list)); log_act(($new ? 'Created ' : 'Updated ') . 'article ' . $n['title']); flash('Saved ✓' . $slugNote, 'ok', in_array($n['status'], ['published', 'scheduled'], true) ? url('blog/' . $n['slug'] . '/') : null); redirect(aurl('blog_edit', ['id' => $n['id']]));
        }
    }
    $h = '<form method="post" class="form-admin">' . csrf_field() . index_switch('seo_', $p['seo'] ?? [], '', (in_array($p['status'], ['published', 'scheduled'], true) && !$new) ? url('blog/' . $p['slug'] . '/') : '') . '<div class="grid2">' . f_text('Title', 'title', $p['title'], ['req' => 1]) . f_text('URL slug', 'slug', $p['slug']) . f_sel('Status', 'status', $p['status'], ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled (goes live at the date below)']) . f_text('Publish date & time', 'date', substr($p['date'], 0, 16), ['type' => 'datetime-local']) . f_sel('Category', 'category', $p['category'], array_combine(blog_cats(), blog_cats())) . f_text('Tags (comma separated)', 'tags', implode(', ', $p['tags'])) . f_text('Author', 'author', $p['author'], ['hint' => 'Blank uses the default author from General Settings.']) . '</div>' . f_area('Excerpt', 'excerpt', $p['excerpt'], 3) . f_img('Featured image', 'image', $p['image'], 'blogs') . f_rte('Content', 'content', $p['content']) . seo_fields('seo_', $p['seo']) . save_bar('Save article', aurl('blog'), (!$new && in_array($p['status'], ['published', 'scheduled'], true)) ? url('blog/' . $p['slug'] . '/') : '') . '</form>';
    admin_out($new ? 'New article' : 'Edit article', $h);
}
