<?php
$sv = biz_services($b); $hrs = $b['hours'] ?? []; $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
$has_hours = array_filter($hrs); $addr = trim(($b['address'] ?? '') . ', ' . ($b['city'] ?? '') . ', ' . ($b['state'] ?? '') . ' ' . ($b['zip'] ?? ''), ' ,');
$has_map = !empty($b['lat']) && !empty($b['lng']);
$tel = preg_replace('/[^0-9+]/', '', $b['phone'] ?? '');
$idea = idea_ctx(); $msg0 = post('message') ?: ($idea ? 'Hi, I found this landscaping idea on ' . site_name() . ': ' . $idea['title'] . ' – ' . abs_url('blog/' . $idea['slug'] . '/') . "\n\nCould you build something like this for my yard? Please tell me what you would need to give me a quote." : '');
$cmap = cat_map(); $mainCat = $sv ? $sv[0] : 'Landscaping';
$svc_slugs = array_values(array_filter($b['services'] ?? [], function ($s) use ($cmap) { return isset($cmap[$s]); }));
$updated = !empty($b['updated']) ? date('M Y', strtotime($b['updated'])) : '';
$areas = array_values(array_filter($b['service_areas'] ?? []));
$city = ($b['city'] ?? '') ?: 'Ocala';
$browse = []; foreach (categories() as $c0) { if (count($browse) >= 3) break; $browse[] = $c0; }
$prs = []; foreach (($b['projects'] ?? []) as $pr) { if (!empty($pr['before']) && !empty($pr['after'])) $prs[] = $pr; }
?><div class="biz-page">
<section class="biz-hero"><div class="wrap biz-hero-in">
  <div><?= breadcrumbs() ?><p class="eyebrow light"><?= e($mainCat) ?> · <?= e($city) ?>, <?= e(($b['state'] ?? '') ?: 'FL') ?></p>
    <h1><?= e($b['name']) ?></h1><p class="lead"><?= e($b['short']) ?></p>
    <p class="hero-badges"><?= badge($b) ?><?php if (!empty($b['featured'])): ?><span class="vbadge feat">Featured</span><?php endif; ?></p>
    <p class="btnrow"><a class="btn" href="#contact">Request a quote</a><?php if ($tel): ?><a class="btn btn-ghost light" href="tel:<?= e($tel) ?>">Call <?= e($b['phone']) ?></a><?php endif; ?><?php if (!empty($b['website'])): ?><a class="btn btn-ghost light" href="<?= e($b['website']) ?>" rel="noopener nofollow" target="_blank">Visit website</a><?php endif; ?></p>
    <?php if ($addr || $areas): ?><p class="biz-hero-meta"><?php if ($addr): ?><span>📍 <?= e($addr) ?></span><?php endif; ?><?php if ($areas): ?><span>Serving <?= e(implode(' · ', array_slice($areas, 0, 4))) ?><?= count($areas) > 4 ? ' +' . (count($areas) - 4) : '' ?></span><?php endif; ?></p><?php endif; ?>
  </div>
  <div class="biz-hero-img"><?= img(biz_img($b), biz_alt($b), '', false) ?><?php if (empty($b['image']) && biz_img($b)): ?><p class="demo-note">Illustrative image – not a project by this business.</p><?php endif; ?></div>
</div></section>
<section class="biz-facts-wrap"><div class="wrap"><ul class="biz-facts">
  <li><b><?= count($svc_slugs) ?: '—' ?></b><span>Services listed</span></li>
  <li><b><?= count($areas) ?: '—' ?></b><span>Service areas</span></li>
  <li><b><?= e(ucfirst($b['verification'] ?? 'unverified')) ?></b><span>Listing status</span></li>
  <li><b><?= e($updated ?: '—') ?></b><span>Last updated</span></li>
  <li><b><?= e($city) ?>, <?= e(($b['state'] ?? '') ?: 'FL') ?></b><span>Location</span></li>
</ul></div></section>

<section class="section biz-main"><div class="wrap">
  <div class="biz-about">
    <p class="eyebrow">About this business</p>
    <h2>About <?= e($b['name']) ?></h2>
    <div class="prose"><?= $b['description'] ? nl2br(e($b['description'])) : '<p class="muted">A detailed description has not been published yet.</p>' ?></div>
  </div>

  <?php if ($svc_slugs): ?>
  <div class="biz-block"><h2 class="h3" id="services">Services offered by <?= e($b['name']) ?></h2>
    <div class="biz-svc-grid"><?php foreach ($svc_slugs as $s): $c = $cmap[$s]; ?><article class="biz-svc"><span class="svc-ico"><?= icon($s) ?></span><h3><?= e($c['name']) ?></h3><p><?= e(excerpt($c['description'] ?? '', 120)) ?></p><a class="more" href="<?= e(svc_url($s)) ?>">More <?= e(strtolower($c['name'])) ?> in Ocala →</a></article><?php endforeach; ?></div>
  </div>
  <?php else: ?>
  <div class="biz-block"><h2 class="h3" id="services">Landscaping services in Ocala</h2>
    <p class="muted"><?= e($b['name']) ?> has not listed individual services on this profile yet. These directory pages compare local providers by service:</p>
    <div class="biz-svc-grid"><?php foreach ($browse as $c0): ?><article class="biz-svc"><span class="svc-ico"><?= icon($c0['slug']) ?></span><h3><?= e($c0['name']) ?></h3><p><?= e(excerpt($c0['description'] ?? '', 110)) ?></p><a class="more" href="<?= e(svc_url($c0['slug'])) ?>">Compare <?= e(strtolower($c0['name'])) ?> in Ocala →</a></article><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <?php if ($areas): ?><div class="biz-block"><h2 class="h3">Areas served</h2><ul class="tags big"><?php foreach ($areas as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <?php if (!empty($b['gallery'])): ?><div class="biz-block"><h2 class="h3">Gallery</h2><div class="gallery"><?php foreach ($b['gallery'] as $i => $g): ?><a href="<?= e(media_url($g)) ?>" data-lightbox="gal"><?= img($g, $b['name'] . ' project photo ' . ($i + 1)) ?></a><?php endforeach; ?></div></div><?php endif; ?>

  <?php if ($prs): ?><div class="biz-block"><h2 class="h3">Before &amp; After</h2><div class="biz-ba-grid"><?php foreach ($prs as $pr): ?><div class="proj"><?= render('ba', ['before' => $pr['before'], 'after' => $pr['after'], 'title' => $pr['title']]) ?><h3><?= e($pr['title']) ?> <small><?= e($pr['category'] ?? '') ?></small></h3><p class="muted"><?= e($pr['description'] ?? '') ?></p></div><?php endforeach; ?></div></div><?php endif; ?>

  <?php if ($has_map): ?><div class="biz-block"><h2 class="h3">Where to find <?= e($b['name']) ?></h2><?php if ($addr): ?><p class="muted"><?= e($addr) ?></p><?php endif; ?><div id="bizmap" class="bizmap" data-lat="<?= (float)$b['lat'] ?>" data-lng="<?= (float)$b['lng'] ?>" data-name="<?= e($b['name']) ?>"></div><p><a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="https://www.openstreetmap.org/directions?to=<?= (float)$b['lat'] ?>%2C<?= (float)$b['lng'] ?>">Get directions</a></p></div><?php endif; ?>
</div></section>

<section class="section alt" id="contact"><div class="wrap">
  <div class="section-head"><p class="eyebrow">Get in touch</p><h2>Request a quote from <?= e($b['name']) ?></h2><p>Call them directly, or send the details here and the directory team forwards your request.</p></div>
  <div class="biz-contact-wrap">
    <div class="biz-contact-side">
      <p class="eyebrow light">Direct contact</p>
      <h3>Talk to <?= e($b['name']) ?></h3>
      <?php if (!empty($b['phone'])): ?><a class="biz-phone" href="tel:<?= e($tel) ?>"><?= e($b['phone']) ?></a><?php endif; ?>
      <dl class="info info-light">
        <?php if ($addr): ?><dt>Address</dt><dd><?= e($addr) ?></dd><?php endif; ?>
        <?php if (!empty($b['email'])): ?><dt>Email</dt><dd><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a></dd><?php endif; ?>
        <?php if (!empty($b['website'])): ?><dt>Website</dt><dd><a href="<?= e($b['website']) ?>" rel="noopener nofollow" target="_blank"><?= e(preg_replace('~^https?://(www\.)?~', '', rtrim($b['website'], '/'))) ?></a></dd><?php endif; ?>
        <?php foreach (($b['social'] ?? []) as $k => $v) if ($v) echo '<dt>' . e(ucfirst($k)) . '</dt><dd><a href="' . e($v) . '" rel="noopener nofollow" target="_blank">' . e(preg_replace('~^https?://(www\.)?~', '', rtrim($v, '/'))) . '</a></dd>'; ?>
        <?php if ($areas): ?><dt>Service areas</dt><dd><?= e(implode(', ', $areas)) ?></dd><?php endif; ?>
        <?php if (!$addr && empty($b['phone']) && empty($b['email']) && empty($b['website']) && !$areas): ?><dt>Listed in</dt><dd><?= e($city) ?>, <?= e(($b['state'] ?? '') ?: 'FL') ?> · <?= e($mainCat) ?></dd><?php endif; ?>
        <?php if ($has_hours): ?><dt>Opening hours</dt><dd><table class="hours hours-light"><?php foreach ($days as $k => $d) if (!empty($hrs[$k])) echo '<tr><th>' . $d . '</th><td>' . e($hrs[$k]) . '</td></tr>'; ?></table></dd><?php endif; ?>
      </dl>
      <div class="side-cta"><?php if (!empty($b['website'])): ?><a class="btn btn-sm btn-light" href="<?= e($b['website']) ?>" rel="noopener nofollow" target="_blank">Visit business website</a><?php endif; ?><?php if ($svc_slugs): ?><a class="btn btn-sm btn-ghost light" href="<?= e(svc_url($svc_slugs[0])) ?>">More <?= e(strtolower($cmap[$svc_slugs[0]]['name'])) ?> in Ocala</a><?php else: ?><a class="btn btn-sm btn-ghost light" href="<?= e(url('services/')) ?>">Browse all services</a><?php endif; ?></div>
      <p class="side-note"><b>Data status:</b> <?= badge($b) ?><?= !empty($b['sources']) ? ' Sources checked: ' . e($b['sources']) : '' ?> Details come from public sources and may be out of date — please confirm with the business. <a href="<?= e(url('contact/')) ?>">Report a correction</a> · <a href="<?= e(url('contact/')) ?>">Own this business?</a></p>
    </div>
    <div class="biz-contact-form">
      <h3 class="h4">Send an inquiry</h3><p class="small">Messages go to the directory team, who pass your request on to the business.</p>
      <?php if ($r): ?><p class="notice <?= $r['ok'] ? 'ok' : 'err' ?>" role="status"><?= e($r['msg']) ?></p><?php endif; ?>
      <?php if (!$r || !$r['ok']): ?><form method="post" class="form form-grid"><?= csrf_field() ?><input type="hidden" name="business" value="<?= e($b['slug']) ?>">
      <label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
      <label class="full">Phone <span class="opt">optional</span><input type="tel" name="phone"></label>
      <label class="full">Message<textarea name="message" rows="5" required><?= e($msg0) ?></textarea></label>
      <input class="hp" type="text" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="btn btn-block" type="submit">Send inquiry</button></form><?php endif; ?>
    </div>
  </div>
</div></section>
<?php
$faqs = $b['faqs'] ?? [];
if (!$faqs) { // auto FAQs, built only from fields that are filled in
    if ($sv) $faqs[] = ['q' => 'What services does ' . $b['name'] . ' list?', 'a' => 'According to the information on this profile, ' . $b['name'] . ' lists: ' . implode(', ', $sv) . '.'];
    if ($addr) $faqs[] = ['q' => 'Where is ' . $b['name'] . ' located?', 'a' => $b['name'] . ' is listed at ' . $addr . '.'];
    if ($areas) $faqs[] = ['q' => 'What areas does ' . $b['name'] . ' serve?', 'a' => 'Listed service areas include ' . implode(', ', $areas) . '.'];
    if (!empty($b['phone'])) $faqs[] = ['q' => 'How can I contact ' . $b['name'] . '?', 'a' => 'You can call ' . $b['phone'] . (!empty($b['website']) ? ' or visit the business website.' : '.')];
    $faqs[] = ['q' => 'Is this listing verified?', 'a' => 'This profile is marked "' . ($b['verification'] ?? 'unverified') . '". Details come from public sources; ' . $b['name'] . ' has not confirmed them through this directory yet. Use the "Own this business?" link to claim and correct the profile.'];
}
if ($faqs): $fq = []; foreach ($faqs as $f0) $fq[] = ['@type' => 'Question', 'name' => $f0['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f0['a']]]; echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $fq], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'; ?><section class="section"><div class="wrap narrow"><p class="eyebrow">Common questions</p><h2>Frequently asked questions</h2><?php foreach ($faqs as $f): ?><details class="acc"><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details><?php endforeach; ?></div></section><?php endif; ?>
<?php $ps = array_slice(posts(), 0, 3); if ($ps): ?><section class="section alt"><div class="wrap"><div class="section-head"><p class="eyebrow">While you plan</p><h2>Landscaping ideas &amp; guides</h2><p>Local advice from the <?= e(site_name()) ?> blog – useful when you are briefing a contractor.</p></div><div class="biz-ideas"><?php foreach ($ps as $p) echo render('post_tile', ['p' => $p]); ?></div></div></section><?php endif; ?>
<?php if ($rel): ?><section class="section"><div class="wrap"><div class="section-head"><p class="eyebrow">Keep comparing</p><h2 class="h3">Other landscaping businesses in <?= e($city) ?></h2></div><div class="grid-3"><?php foreach ($rel as $x) echo biz_card($x); ?></div><p class="center"><a class="btn btn-ghost" href="<?= e(url('businesses/')) ?>">See all landscaping businesses in Ocala</a></p></div></section><?php endif; ?>
</div>
