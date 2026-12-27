<?php
$t = theme(); $h = $t['home']; $cm = categories(); $all = businesses(); $ps = posts();
$feat = [];
if (!empty($h['featured'])) foreach ($h['featured'] as $s) { $x = business($s); if ($x) $feat[] = $x; }
if (!$feat) $feat = array_values(array_filter($all, function ($x) { return !empty($x['featured']); }));
if (!$feat) $feat = array_slice($all, 0, 6);
$feat = array_slice($feat, 0, 6);
$stats = [];
foreach (lines($h['stats']) as $ln) { $p = explode('|', $ln); if (count($p) === 2) $stats[] = [trim($p[0]), trim($p[1])]; }
if (!$stats) $stats = [['Local businesses listed', count($all)], ['Service categories', count($cm)], ['Helpful articles', count($ps)]];
foreach ($h['sections'] as $sec) { if (empty($sec['on'])) continue; switch ($sec['id']) {
case 'hero': ?>
<section class="hero">
  <div class="hero-bg" aria-hidden="true"><svg class="leaf l1" viewBox="0 0 200 200"><path d="M100 190C100 100 130 40 190 10c0 80-30 140-90 180z" fill="currentColor"/></svg><svg class="leaf l2" viewBox="0 0 200 200"><path d="M100 190C90 120 50 70 5 60c0 65 30 110 95 130z" fill="currentColor"/></svg></div>
  <div class="wrap hero-in">
    <div class="hero-copy">
      <p class="eyebrow light">Ocala, Florida</p>
      <h1><?= e($h['hero_title']) ?></h1>
      <p class="lead"><?= e($h['hero_text']) ?></p>
      <form class="hero-search" action="<?= e(url('find-landscapers/')) ?>" method="get" role="search">
        <label class="sr" for="hq">Search businesses</label><input id="hq" name="q" type="search" placeholder="Search businesses">
        <div class="custom-select-wrap" id="heroServiceSelect">
          <label class="sr" for="hc">Service</label>
          <input type="hidden" id="hc" name="cat" value="">
          <button type="button" class="custom-select-trigger" aria-haspopup="listbox" aria-expanded="false"><span>All services</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></button>
          <div class="custom-select-dropdown" role="listbox">
            <div role="option" aria-selected="true" data-value="" class="custom-option selected">All services</div>
            <?php foreach ($cm as $c): ?><div role="option" aria-selected="false" data-value="<?= e($c['slug']) ?>" class="custom-option"><?= e($c['name']) ?></div><?php endforeach; ?>
          </div>
        </div>
        <button class="btn" type="submit">Explore Businesses</button>
      </form>
      <p><a class="btn btn-ghost light" href="<?= e(url('explore-the-map/')) ?>">Explore Map</a></p>
    </div>
    <div class="hero-art"><?= img($h['hero_image'] ?: (stock('hero') ?: 'assets/images/hero.svg'), 'Landscaped garden in Ocala, Florida', '', false) ?></div>
  </div>
  <div class="wrap stats" id="stats"><?php foreach ($stats as $s): ?><div><b data-count="<?= e(preg_replace('/[^0-9]/', '', $s[1])) ?>"><?= e($s[1]) ?></b><span><?= e($s[0]) ?></span></div><?php endforeach; ?></div>
</section>
<?php break; case 'map': ?>
<section class="section" id="map-section"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Interactive map</p><h2>Explore Ocala Landscapers on the Map</h2><p class="muted">Search by name, filter by service or distance, and click a marker to see the business.</p></div><?= render('map_embed') ?></div></section>
<?php break; case 'featured': ?>
<section class="section alt"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Featured</p><h2>Landscaping Businesses in Ocala</h2><?= leaf_divider() ?></div>
<?php if ($feat): ?><div class="grid-3"><?php foreach ($feat as $x) echo biz_card($x); ?></div><p class="center"><a class="btn btn-ghost" href="<?= e(url('find-landscapers/')) ?>">View all businesses</a></p><?php else: ?><p class="center muted">No businesses are published yet.</p><?php endif; ?></div></section>
<?php break; case 'services': ?>
<section class="section"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Services</p><h2>Landscaping Services</h2><?= leaf_divider() ?></div>
<div class="grid-4"><?php foreach ($cm as $c): ?>
<a class="svc reveal" href="<?= e(svc_url($c['slug'])) ?>"><?php if ($ci = (!empty($c['image']) ? $c['image'] : stock('svc-' . $c['slug']))) echo img($ci, $c['name'], 'svc-img'); else echo '<span class="svc-ico">' . icon($c['slug']) . '</span>'; ?><h3><?= e($c['name']) ?></h3><p><?= e($c['description']) ?></p><span class="more">Explore Businesses →</span></a>
<?php endforeach; ?></div></div></section>
<?php break; case 'beforeafter': ?>
<section class="section alt"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Transformations</p><h2>Before &amp; After</h2><p class="muted">Drag the handle to compare. Business profiles show authentic projects only when the business has supplied them.</p></div>
<?php $demo = ['Overgrown lawn to maintained lawn' => [stock('ba-before') ?: 'assets/images/demo-before.svg', stock('ba-after') ?: 'assets/images/demo-after.svg']]; foreach ($demo as $ttl => $im): ?>
<div class="ba-wrap reveal"><?= render('ba', ['before' => $im[0], 'after' => $im[1], 'title' => $ttl]) ?><p class="demo-note">Demonstration images – not a project by any listed business.</p></div>
<?php endforeach; ?></div></section>
<?php break; case 'why': ?>
<section class="section"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Why use this directory</p><h2>Find, compare and connect locally</h2><?= leaf_divider() ?></div>
<div class="grid-3 why"><?php foreach ([['Discover local businesses', 'Browse landscapers, lawn care crews and tree services serving Ocala and Marion County.'], ['Real business profiles', 'Every profile shows its source status, so you know what has been verified and what has not.'], ['Compare services', 'Filter by service category to see who offers design, irrigation, hardscaping or tree care.'], ['See them on a map', 'Locate businesses on an OpenStreetMap map and get directions.'], ['Explore projects', 'View galleries and before/after projects that businesses have supplied.'], ['Outdoor inspiration', 'Read practical, Florida-specific guides before you start.']] as $w): ?><div class="why-i reveal"><h3><?= e($w[0]) ?></h3><p><?= e($w[1]) ?></p></div><?php endforeach; ?></div></div></section>
<?php break; case 'inspiration': ?>
<section class="section alt"><div class="wrap"><div class="section-head reveal"><p class="eyebrow">Inspiration</p><h2>Landscaping Inspiration for Florida Yards</h2></div>
<div class="insp"><?php foreach ([['Florida-friendly planting', 'Native and low-water plants that suit Central Florida.'], ['Front yard ideas', 'Curb appeal that works with sun, sand and storms.'], ['Backyard transformations', 'From bare lawn to usable outdoor rooms.'], ['Outdoor living spaces', 'Patios, pergolas and shaded seating.'], ['Tropical touches', 'Palms and bold foliage, chosen for our climate.']] as $i => $s): ?><?php $si = stock('insp-' . $i); ?><a class="insp-i i<?= $i ?> reveal<?= $si ? ' has-img' : '' ?>" href="<?= e(url('landscaping-ideas/')) ?>"<?= $si ? ' style="background-image:linear-gradient(180deg,rgba(23,63,50,.1),rgba(23,63,50,.82)),url(' . e(url($si)) . ')"' : '' ?>><span><?= e($s[0]) ?></span><small><?= e($s[1]) ?></small></a><?php endforeach; ?></div></div></section>
<?php break; case 'blog': $fp = $ps ? $ps[0] : null; ?>
<section class="section blog-hl" id="ideas" style="padding-top: 10px; padding-bottom: 20px;"><div class="wrap">
<div class="section-head reveal"><p class="eyebrow">Ideas &amp; Inspiration</p><h2>Landscaping Ideas for Ocala &amp; Florida Yards</h2><p class="muted">Fresh ideas, plant guides and project inspiration from our editorial team.</p></div>
<?php if ($fp): $fu = url('blog/' . $fp['slug'] . '/'); ?>
<a class="feat-post reveal" href="<?= e($fu) ?>"><span class="fp-img"><?= img(post_img($fp), $fp['title']) ?></span><span class="fp-body"><span class="cat"><?= e($fp['category']) ?></span><b class="fp-t"><?= e($fp['title']) ?></b><span><?= e(excerpt($fp['excerpt'] ?: $fp['content'], 200)) ?></span><span class="more">Read the article →</span></span></a>
<div class="ideas"><?php foreach (array_slice($ps, 1, 6) as $p) echo render('post_tile', ['p' => $p]); ?></div>
<?php else: ?><p class="center muted">Articles are coming soon.</p><?php endif; ?>
<p class="chips center"><?php foreach (blog_cats() as $c) echo '<a href="' . e(url('blog/?cat=' . urlencode($c))) . '">' . e($c) . '</a>'; ?></p>
<p class="center"><a class="btn" href="<?= e(url('blog/')) ?>">Browse all landscaping ideas</a></p></div></section>
<?php break; case 'cta': ?>
<section class="cta"><div class="wrap center reveal"><h2><?= e($h['cta_title']) ?></h2><p><?= e($h['cta_text']) ?></p><a class="btn btn-light" href="<?= e(url('find-landscapers/')) ?>"><?= e($h['cta_button']) ?></a></div></section>
<?php break; } } ?>
