<?php
global $PAGE;
$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$b = trim(BASE, '/');
if ($b !== '' && strpos($path, $b) === 0) $path = trim(substr($path, strlen($b)), '/');
$path = rawurldecode($path);
if (preg_match('/[^A-Za-z0-9\-_\/\.]/', $path)) $path = '__bad__';
$seg = $path === '' ? [] : explode('/', $path);
$nav = db_read('navigation', ['header' => [], 'footer' => []]);
$theme = theme(); $G = settings()['general'];

function out($html, $code = 200) {
    global $PAGE, $path;
    if (in_array($path, ['find-landscapers', 'landscaping-services', 'explore-the-map', 'landscaping-ideas', 'blog', 'submit-listing', 'contact'], true) && core_noindex($path)) $PAGE['robots'] = 'noindex,follow';
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo render('layout', ['content' => $html]);
    exit;
}
function not_found() {
    global $PAGE, $seg;
    if (count($seg) === 1) foreach (businesses() as $x) if (in_array($seg[0], $x['old_slugs'] ?? [], true)) { header('Location: ' . biz_url($x), true, 301); exit; }
    if (count($seg) === 2 && $seg[0] === 'blog') foreach (posts() as $x) if (in_array($seg[1], $x['old_slugs'] ?? [], true)) { header('Location: ' . url('blog/' . $x['slug'] . '/'), true, 301); exit; }
    $PAGE = ['title' => 'Page not found | ' . site_name(), 'desc' => '', 'robots' => 'noindex,follow'];
    out(render('404'), 404);
}
function set_page($title, $desc, $canon, $crumbs = [], $extra = []) {
    global $PAGE;
    $PAGE = array_merge(['title' => $title, 'desc' => $desc, 'canonical' => preg_match('~^https?://~', $canon) ? $canon : abs_url($canon), 'crumbs' => $crumbs], $extra);
}
function page_seo($seo, $def_title, $def_desc, $canon, $crumbs) {
    set_page(($seo['title'] ?? '') !== '' ? $seo['title'] : title_fit($def_title), ($seo['desc'] ?? '') !== '' ? $seo['desc'] : $def_desc, ($seo['canonical'] ?? '') !== '' ? $seo['canonical'] : $canon, $crumbs,
        ['robots' => ($seo['robots'] ?? '') ?: 'index,follow', 'og_title' => ($seo['og_title'] ?? '') ?: null, 'og_desc' => ($seo['og_desc'] ?? '') ?: null, 'image' => ($seo['og_image'] ?? '') ?: null]);
}
function paginate($items, $per, $pg) { $n = max(1, (int)ceil(count($items) / $per)); $pg = max(1, min($n, $pg)); return [array_slice($items, ($pg - 1) * $per, $per), $pg, $n]; }
function pager($pg, $n, $params = []) {
    if ($n < 2) return '';
    $o = '<nav class="pager" aria-label="Pagination">';
    for ($i = 1; $i <= $n; $i++) { $q = http_build_query(array_merge($params, ['page' => $i])); $o .= $i === $pg ? '<span aria-current="page">' . $i . '</span>' : '<a href="?' . e($q) . '">' . $i . '</a>'; }
    return $o . '</nav>';
}
function handle_form($type) {
    $res = ['ok' => false, 'msg' => ''];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
    if (!csrf_ok()) return ['ok' => false, 'msg' => 'Your session expired. Please reload the page and try again.'];
    if (post('website_url') !== '') return ['ok' => true, 'msg' => 'Thank you!']; // honeypot
    sess();
    if (($_SESSION['form_n'] ?? 0) >= 8) return ['ok' => false, 'msg' => 'Too many submissions. Please try again later.'];
    $_SESSION['form_n'] = ($_SESSION['form_n'] ?? 0) + 1;
    $name = str_replace(["\r", "\n"], ' ', mb_substr(post('name'), 0, 120)); $email = clean_email(post('email'));
    if ($name === '' || $email === '') return ['ok' => false, 'msg' => 'Please provide your name and a valid email address.'];
    if ($type === 'inquiry') {
        $msg = mb_substr(post('message'), 0, 3000);
        if ($msg === '') return ['ok' => false, 'msg' => 'Please write a message.'];
        $list = db_read('inquiries', []);
        $list[] = ['id' => bin2hex(random_bytes(4)), 'date' => date('c'), 'name' => $name, 'email' => $email, 'phone' => clean_phone(post('phone')), 'business' => slugify(post('business', '')) === 'item' ? '' : slugify(post('business')), 'message' => $msg];
        db_write('inquiries', $list);
        $to = settings()['general']['email'];
        if ($to) @mail($to, 'New website inquiry from ' . $name, $msg . "\n\nFrom: $name <$email>", 'Reply-To: ' . $email);
        return ['ok' => true, 'msg' => 'Thank you! Your message has been received.'];
    }
    $biz = mb_substr(post('biz_name'), 0, 150);
    if ($biz === '') return ['ok' => false, 'msg' => 'Please enter the business name.'];
    $list = db_read('submissions', []);
    $list[] = ['id' => bin2hex(random_bytes(4)), 'date' => date('c'), 'contact_name' => $name, 'contact_email' => $email, 'name' => $biz, 'address' => mb_substr(post('address'), 0, 200), 'city' => mb_substr(post('city'), 0, 80), 'phone' => clean_phone(post('phone')), 'website' => clean_url(post('website')), 'services' => mb_substr(post('services'), 0, 500), 'description' => mb_substr(post('description'), 0, 2000)];
    db_write('submissions', $list);
    return ['ok' => true, 'msg' => 'Thank you! Your listing was submitted for review. Submitted details are marked unverified until checked.'];
}

/* ----- canonical redirects ----- */
$rawpath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path !== '' && strpos($path, 'api/') !== 0 && substr($rawpath, -1) !== '/' && !preg_match('~\.[a-z0-9]{2,4}$~i', $path)) {
    $qs = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    header('Location: ' . BASE . '/' . $path . '/' . ($qs !== '' ? '?' . $qs : ''), true, 301); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === 'blog' && get('cat') !== '' && ($cn0 = get('cat')) && in_array($cn0, blog_cats(), true)) { header('Location: ' . blog_cat_url($cn0), true, 301); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === 'find-landscapers' && get('cat') !== '' && isset(cat_map()[get('cat')]) && get('q') === '' && get('loc') === '' && get('idea') === '') { header('Location: ' . svc_url(get('cat')), true, 301); exit; }

/* ----- non-page endpoints ----- */
$first = $seg[0] ?? '';
if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /data/\n" . trim(seo_settings()['robots_extra']) . "\n\nSitemap: " . abs_url('sitemap.xml') . "\n"; exit;
}
if ($path === 'sitemap.xml') {
    $sm = seo_settings()['sitemap']; $dm = function ($f) { $x = DATA . '/' . $f . '.json'; return is_file($x) ? date('Y-m-d', filemtime($x)) : null; };
    $latest = posts() ? substr(posts()[0]['updated'] ?: posts()[0]['date'], 0, 10) : null;
    $u = []; if (strpos(seo_settings()['home']['robots'], 'noindex') === false) $u[] = ['', max((string)$dm('businesses'), (string)$latest) ?: null, []];
    foreach (['find-landscapers' => 'businesses', 'landscaping-services' => 'categories', 'explore-the-map' => 'businesses', 'blog' => null, 'landscaping-ideas' => null] as $k => $f0) if (!core_noindex($k)) $u[] = [$k . '/', $f0 ? $dm($f0) : $latest, []];
    if ($sm['pages']) foreach (pages() as $p) if (!in_array($p['seo']['robots'] ?? '', ['noindex,nofollow', 'noindex,follow'], true)) $u[] = [$p['slug'] . '/', $dm('pages'), []];
    if ($sm['businesses']) foreach (businesses() as $x) if (!in_array($x['seo']['robots'] ?? '', ['noindex,follow', 'noindex,nofollow'], true) && !thin_business($x)) $u[] = [$x['slug'] . '/', substr($x['updated'] ?? '', 0, 10) ?: null, !empty($x['image']) ? [$x['image']] : []];
    if ($sm['categories']) { foreach (categories() as $c) { if (!empty($c['noindex'])) continue; foreach (businesses() as $x) if (in_array($c['slug'], $x['services'] ?? [], true)) { $u[] = ['services/' . $c['slug'] . '/', $dm('categories'), []]; break; } } foreach (blog_cats() as $c) if (!in_array(slugify($c), seo_settings()['noindex_blogcats'], true)) $u[] = ['blog/category/' . slugify($c) . '/', $latest, []]; }
    if ($sm['blog']) foreach (posts() as $x) if (!in_array($x['seo']['robots'] ?? '', ['noindex,follow', 'noindex,nofollow'], true)) $u[] = ['blog/' . $x['slug'] . '/', substr($x['updated'] ?: $x['date'], 0, 10), !empty($x['image']) ? [$x['image']] : []];
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
    foreach ($u as $r) { echo '<url><loc>' . e(abs_url($r[0])) . '</loc>' . ($r[1] ? '<lastmod>' . e($r[1]) . '</lastmod>' : ''); foreach ($r[2] as $im) echo '<image:image><image:loc>' . e(preg_match('~^https?:~', $im) ? $im : abs_url($im)) . '</image:loc></image:image>'; echo '</url>'; }
    echo '</urlset>'; exit;
}
if ($path === 'api/businesses') {
    $o = [];
    foreach (businesses() as $x) $o[] = ['slug' => $x['slug'], 'name' => $x['name'], 'url' => biz_url($x), 'img' => !empty($x['image']) ? media_url($x['image']) : '', 'address' => trim(($x['address'] ?? '') . ' ' . ($x['city'] ?? '') . ' ' . ($x['state'] ?? '') . ' ' . ($x['zip'] ?? '')), 'city' => $x['city'] ?? '', 'areas' => $x['service_areas'] ?? [], 'phone' => $x['phone'] ?? '', 'services' => $x['services'] ?? [], 'service_names' => biz_services($x), 'short' => excerpt($x['short'] ?? '', 110), 'lat' => ($x['lat'] ?? '') !== '' && $x['lat'] !== null ? (float)$x['lat'] : null, 'lng' => ($x['lng'] ?? '') !== '' && $x['lng'] !== null ? (float)$x['lng'] : null, 'verification' => $x['verification'] ?? 'unverified'];
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=300');
    echo json_encode($o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
}

/* ----- pages ----- */
if ($path === '') {
    $h = seo_settings()['home'];
    $title = $h['title'] ?: 'Landscapers in Ocala, FL | ' . site_name();
    $desc = $h['desc'] ?: 'Find landscapers, lawn care, tree service and irrigation pros in Ocala, Florida. Browse local business profiles, compare services and explore them on a map.';
    page_seo(['title' => $title, 'desc' => $desc, 'canonical' => $h['canonical'], 'og_title' => $h['og_title'], 'og_desc' => $h['og_desc'], 'og_image' => $h['og_image'], 'robots' => $h['robots']], '', '', '', []);
    $PAGE['title'] = $title; $PAGE['desc'] = $desc; if (empty($h['canonical'])) $PAGE['canonical'] = abs_url('');
    $PAGE['map'] = true; $PAGE['home'] = true;
    $PAGE['schema'] = [org_schema(), ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => abs_url('#website'), 'name' => site_name(), 'url' => abs_url(''), 'publisher' => ['@id' => abs_url('#org')], 'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('find-landscapers/?q={search_term_string}'), 'query-input' => 'required name=search_term_string']]];
    out(render('home'));
}
if ($path === 'find-landscapers') {
    $all = businesses(); $q = get('q'); $cat = get('cat'); $loc = get('loc'); $sort = get('sort', 'az'); $view = get('view') === 'list' ? 'list' : 'grid';
    $f = array_values(array_filter($all, function ($x) use ($q, $cat, $loc) {
        if ($q !== '' && stripos($x['name'] . ' ' . ($x['short'] ?? ''), $q) === false) return false;
        if ($cat !== '' && !in_array($cat, $x['services'] ?? [], true)) return false;
        if ($loc !== '' && stripos(($x['address'] ?? '') . ' ' . ($x['city'] ?? '') . ' ' . ($x['zip'] ?? '') . ' ' . implode(' ', $x['service_areas'] ?? []), $loc) === false) return false;
        return true;
    }));
    if ($sort === 'za') $f = array_reverse($f);
    $feat = array_values(array_filter($all, function ($x) { return !empty($x['featured']); }));
    list($items, $pg, $np) = paginate($f, 9, (int)get('page', '1'));
    $cm = cat_map(); $cn = $cat !== '' && isset($cm[$cat]) ? $cm[$cat]['name'] : '';
    $ttl = $cn ? $cn . ' in Ocala, FL' : 'Find Landscapers in Ocala, FL';
    set_page($ttl . ' | ' . site_name(), 'Browse ' . count($all) . ' landscaping, lawn care and tree service businesses in Ocala, Florida. Filter by service and location.', 'find-landscapers/' . ($cat !== '' && $cn ? '?cat=' . $cat : ''), [['Home', ''], ['Find Landscapers', 'find-landscapers/']], ['robots' => ($q !== '' || $loc !== '' || $pg > 1) ? 'noindex,follow' : 'index,follow']);
    $list = []; $i = 1; foreach ($f as $x) $list[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => abs_url($x['slug'] . '/'), 'name' => $x['name']];
    $PAGE['schema'] = [['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $ttl, 'itemListElement' => $list]];
    out(render('directory', compact('items', 'f', 'feat', 'pg', 'np', 'q', 'cat', 'loc', 'sort', 'view', 'cn', 'ttl')));
}
if ($first === 'services' && count($seg) === 2) {
    $cm0 = cat_map();
    if (!isset($cm0[$seg[1]])) not_found();
    $c = $cm0[$seg[1]];
    $bl = array_values(array_filter(businesses(), function ($x) use ($c) { return in_array($c['slug'], $x['services'] ?? [], true); }));
    $rel = array_values(array_filter(posts(), function ($p) use ($c) { foreach (post_services($p) as $sv) if ($sv['slug'] === $c['slug']) return true; return false; }));
    $ttl = $c['name'] . ' in Ocala, FL';
    $d = ($c['seo_desc'] ?? '') ?: 'Find ' . strtolower($c['name']) . ' businesses in Ocala, Florida. ' . $c['description'] . ' Compare local listings and see them on a map.';
    set_page(($c['seo_title'] ?? '') ?: title_fit($ttl), $d, 'services/' . $c['slug'] . '/', [['Home', ''], ['Landscaping Services', 'landscaping-services/'], [$c['name'], 'services/' . $c['slug'] . '/']], ['robots' => ($bl && empty($c['noindex'])) ? 'index,follow' : 'noindex,follow']);
    $li = []; $i = 1; foreach ($bl as $x) $li[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => abs_url($x['slug'] . '/'), 'name' => $x['name']];
    $fq = []; foreach (($c['faqs'] ?? []) as $f) $fq[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
    $PAGE['schema'] = [['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $c['name'], 'serviceType' => $c['name'], 'description' => $c['description'], 'areaServed' => ['@type' => 'City', 'name' => 'Ocala', 'containedInPlace' => ['@type' => 'State', 'name' => 'Florida']], 'url' => abs_url('services/' . $c['slug'] . '/')], ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $ttl, 'itemListElement' => $li], $fq ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $fq] : []];
    out(render('service', compact('c', 'bl', 'rel', 'ttl')));
}
if ($path === 'landscaping-services') {
    set_page('Landscaping Services in Ocala, FL | ' . site_name(), 'Landscape design, lawn maintenance, tree trimming, irrigation, hardscaping and more. Explore Ocala landscaping services and the businesses that offer them.', 'landscaping-services/', [['Home', ''], ['Landscaping Services', 'landscaping-services/']]);
    out(render('services'));
}
if ($path === 'explore-the-map') {
    set_page('Ocala Landscaping Business Map | ' . site_name(), 'Explore Ocala landscaping businesses on an interactive OpenStreetMap map. Search by name, service, location and distance.', 'explore-the-map/', [['Home', ''], ['Explore the Map', 'explore-the-map/']]);
    $PAGE['map'] = true;
    out(render('map_page'));
}
if ($path === 'landscaping-ideas') {
    set_page('Landscaping Ideas for Ocala & Central Florida | ' . site_name(), 'Front yard, backyard, outdoor living and Florida-friendly landscaping inspiration for Ocala homes.', 'landscaping-ideas/', [['Home', ''], ['Landscaping Ideas', 'landscaping-ideas/']]);
    out(render('ideas'));
}
if ($path === 'contact') {
    $r = handle_form('inquiry');
    set_page('Contact Us | ' . site_name(), 'Contact the ' . site_name() . ' team with questions, corrections or partnership enquiries.', 'contact/', [['Home', ''], ['Contact', 'contact/']]);
    out(render('contact', ['r' => $r, 'pg' => page_by_slug('contact')]));
}
if ($path === 'submit-listing') {
    $r = handle_form('submission');
    set_page('Submit Your Landscaping Business | ' . site_name(), 'Submit your Ocala landscaping, lawn care or tree service business for review.', 'submit-listing/', [['Home', ''], ['Submit a Listing', 'submit-listing/']]);
    out(render('submit', ['r' => $r]));
}
if ($path === 'sitemap') {
    set_page('Sitemap | ' . site_name(), 'HTML sitemap of all pages, businesses and articles.', 'sitemap/', [['Home', ''], ['Sitemap', 'sitemap/']]);
    out(render('sitemap_page'));
}
if ($first === 'blog' && count($seg) === 3 && $seg[1] === 'category') {
    $cat = blog_cat_by_slug($seg[2]); if (!$cat) not_found();
    $f = array_values(array_filter(posts(), function ($p) use ($cat) { return $p['category'] === $cat; }));
    list($items, $pg, $np) = paginate($f, 9, (int)get('page', '1'));
    $intro = blog_cat_intro($cat);
    set_page(title_fit($cat . ' – Ocala Landscaping Blog'), $intro, 'blog/category/' . slugify($cat) . '/', [['Home', ''], ['Blog', 'blog/'], [$cat, 'blog/category/' . slugify($cat) . '/']], ['robots' => ($pg > 1 || in_array(slugify($cat), seo_settings()['noindex_blogcats'], true)) ? 'noindex,follow' : 'index,follow']);
    out(render('blog_list', ['items' => $items, 'pg' => $pg, 'np' => $np, 'cat' => $cat, 'tag' => '', 'intro' => $intro]));
}
if ($first === 'blog') {
    if (count($seg) === 1) {
        $cat = get('cat'); $tag = get('tag'); $all = posts();
        $f = array_values(array_filter($all, function ($p) use ($cat, $tag) { return ($cat === '' || $p['category'] === $cat) && ($tag === '' || in_array($tag, $p['tags'] ?? [], true)); }));
        list($items, $pg, $np) = paginate($f, 9, (int)get('page', '1'));
        set_page(($cat ?: 'Landscaping Blog') . ' | ' . site_name(), 'Practical landscaping, lawn care and garden advice for Ocala and Central Florida.', 'blog/' . ($cat ? '?cat=' . urlencode($cat) : ''), [['Home', ''], ['Blog', 'blog/']], ['robots' => ($tag !== '' || $pg > 1) ? 'noindex,follow' : 'index,follow']);
        out(render('blog_list', ['items' => $items, 'pg' => $pg, 'np' => $np, 'cat' => $cat, 'tag' => $tag, 'intro' => '']));
    }
    $p = post_by_slug($seg[1]);
    if (!$p || count($seg) > 2) not_found();
    $rel = array_slice(array_values(array_filter(posts(), function ($x) use ($p) { return $x['slug'] !== $p['slug'] && $x['category'] === $p['category']; })), 0, 3);
    if (count($rel) < 3) foreach (posts() as $x) { if ($x['slug'] !== $p['slug'] && count($rel) < 3 && !in_array($x, $rel, true)) $rel[] = $x; }
    $s = $p['seo'] ?? [];
    page_seo($s, $p['title'], $p['meta_desc'] ?? excerpt($p['excerpt'] ?: $p['content'], 155), 'blog/' . $p['slug'] . '/', [['Home', ''], ['Blog', 'blog/'], [$p['title'], 'blog/' . $p['slug'] . '/']]);
    $PAGE['title'] = !empty($s['title']) ? $s['title'] : title_fit($p['title']);
    $PAGE['og_type'] = 'article'; $PAGE['image'] = ($s['og_image'] ?? '') ?: ($p['image'] ?? null);
    $G2 = settings()['general'];
    $PAGE['schema'] = [['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => $PAGE['desc'], 'image' => abs_url($p['image'] ?: default_og()), 'datePublished' => $p['date'], 'dateModified' => $p['updated'] ?: $p['date'], 'author' => ['@type' => 'Organization', 'name' => $p['author'] ?: $G2['author'], 'url' => abs_url('about/')], 'publisher' => ['@id' => abs_url('#org')], 'mainEntityOfPage' => abs_url('blog/' . $p['slug'] . '/')]];
    out(render('blog_post', ['p' => $p, 'rel' => $rel]));
}
if (count($seg) === 1 && $seg[0] !== '' && $b = business($seg[0])) {
    $s = $b['seo'] ?? [];
    $d = $b['short'] ?: excerpt($b['description'] ?? '', 155);
    page_seo($s, $b['name'] . ' – Landscaping in Ocala, FL', $d, $b['slug'] . '/', [['Home', ''], ['Find Landscapers', 'find-landscapers/'], [$b['name'], $b['slug'] . '/']]);
    $PAGE['image'] = ($s['og_image'] ?? '') ?: ($b['image'] ?? null);
    if (thin_business($b) && ($s['robots'] ?? 'index,follow') === 'index,follow') $PAGE['robots'] = 'noindex,follow'; // not enough real information yet
    $PAGE['map'] = !empty($b['lat']) && !empty($b['lng']);
    $ld = null;
    if (!empty($b['address']) && !empty($b['phone'])) { // only emit LocalBusiness when the data supports it
        $ld = ['@context' => 'https://schema.org', '@type' => 'HomeAndConstructionBusiness', 'name' => $b['name'], 'url' => abs_url($b['slug'] . '/'), 'description' => $d, 'telephone' => $b['phone'], 'email' => $b['email'] ?: null, 'image' => $b['image'] ? abs_url($b['image']) : null, 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $b['address'], 'addressLocality' => $b['city'] ?: null, 'addressRegion' => $b['state'] ?: null, 'postalCode' => $b['zip'] ?: null, 'addressCountry' => 'US'], 'geo' => (!empty($b['lat']) && !empty($b['lng'])) ? ['@type' => 'GeoCoordinates', 'latitude' => (float)$b['lat'], 'longitude' => (float)$b['lng']] : null, 'areaServed' => $b['service_areas'] ?: null, 'hasOfferCatalog' => biz_services($b) ? ['@type' => 'OfferCatalog', 'name' => 'Services', 'itemListElement' => array_map(function ($n) { return ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $n, 'areaServed' => 'Ocala, FL']]; }, biz_services($b))] : null, 'sameAs' => array_values(array_filter(array_merge([$b['website']], array_values($b['social'] ?? [])))) ?: null];
    }
    $PAGE['schema'] = $ld ? [$ld] : [];
    $rel = array_slice(array_values(array_filter(businesses(), function ($x) use ($b) { return $x['slug'] !== $b['slug']; })), 0, 3);
    $r = handle_form('inquiry');
    out(render('business', ['b' => $b, 'rel' => $rel, 'r' => $r]));
}
if (count($seg) === 1 && $p = page_by_slug($seg[0])) {
    page_seo($p['seo'] ?? [], $p['title'], excerpt($p['content'], 155), $p['slug'] . '/', [['Home', ''], [$p['title'], $p['slug'] . '/']]);
    out(render('page', ['p' => $p]));
}
not_found();
