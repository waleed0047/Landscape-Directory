<?php
$sv = biz_services($b); $hrs = $b['hours'] ?? []; $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
$has_hours = array_filter($hrs); $addr = trim(($b['address'] ?? '') . ', ' . ($b['city'] ?? '') . ', ' . ($b['state'] ?? '') . ' ' . ($b['zip'] ?? ''), ' ,');
$has_map = !empty($b['lat']) && !empty($b['lng']);
$tel = preg_replace('/[^0-9+]/', '', $b['phone'] ?? '');
$idea = idea_ctx(); $msg0 = post('message') ?: ($idea ? 'Hi, I found this landscaping idea on ' . site_name() . ': ' . $idea['title'] . ' – ' . abs_url('blog/' . $idea['slug'] . '/') . "\n\nCould you build something like this for my yard? Please tell me what you would need to give me a quote." : '');
$cmap = cat_map(); $mainCat = $sv ? $sv[0] : 'Landscaping';
?>
<section class="biz-hero"><div class="wrap biz-hero-in">
  <div><?= breadcrumbs() ?><p class="eyebrow light"><?= e($mainCat) ?> · Ocala, FL</p><h1><?= e($b['name']) ?></h1><p class="lead"><?= e($b['short']) ?></p>
  <p><?= badge($b) ?></p>
  <p class="btnrow"><a class="btn" href="#contact">Contact</a><?php if (!empty($b['website'])): ?><a class="btn btn-ghost light" href="<?= e($b['website']) ?>" rel="noopener nofollow" target="_blank">Website</a><?php endif; ?><?php if ($tel): ?><a class="btn btn-ghost light" href="tel:<?= e($tel) ?>">Call</a><?php endif; ?></p></div>
  <div class="biz-hero-img"><?= img(biz_img($b), $b['name'] . ' – landscaping in Ocala, FL', '', false) ?><?php if (empty($b['image']) && biz_img($b)): ?><p class="demo-note">Stock photo – not a project by this business.</p><?php endif; ?></div>
</div></section>
<section class="section"><div class="wrap biz-grid">
  <div>
    <h2>About <?= e($b['name']) ?></h2><div class="prose"><?= $b['description'] ? nl2br(e($b['description'])) : '<p class="muted">A detailed description has not been published yet.</p>' ?></div>
    <?php if ($sv): ?><h2 class="h3">Services</h2><ul class="tags big"><?php foreach ($b['services'] as $s) if (isset($cmap[$s])) echo '<li><a href="' . e(svc_url($s)) . '">' . e($cmap[$s]['name']) . '</a></li>'; ?></ul><?php endif; ?>
    <?php if (!empty($b['gallery'])): ?><h2 class="h3">Gallery</h2><div class="gallery"><?php foreach ($b['gallery'] as $i => $g): ?><a href="<?= e(media_url($g)) ?>" data-lightbox="gal"><?= img($g, $b['name'] . ' project photo ' . ($i + 1)) ?></a><?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($b['projects'])): ?><h2 class="h3">Before &amp; After Projects</h2><?php foreach ($b['projects'] as $pr): if (empty($pr['before']) || empty($pr['after'])) continue; ?><div class="proj"><?= render('ba', ['before' => $pr['before'], 'after' => $pr['after'], 'title' => $pr['title']]) ?><h3><?= e($pr['title']) ?> <small><?= e($pr['category'] ?? '') ?></small></h3><p class="muted"><?= e($pr['description'] ?? '') ?></p></div><?php endforeach; endif; ?>
    <?php if ($has_map): ?><h2 class="h3">Location</h2><div id="bizmap" class="bizmap" data-lat="<?= (float)$b['lat'] ?>" data-lng="<?= (float)$b['lng'] ?>" data-name="<?= e($b['name']) ?>"></div><p><a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="https://www.openstreetmap.org/directions?to=<?= (float)$b['lat'] ?>%2C<?= (float)$b['lng'] ?>">Get directions</a></p><?php endif; ?>
  </div>
  <aside class="biz-side" id="contact">
    <div class="panel"><h2 class="h3">Business information</h2><dl class="info">
      <?php if ($addr): ?><dt>Address</dt><dd><?= e($addr) ?></dd><?php endif; ?>
      <?php if (!empty($b['phone'])): ?><dt>Phone</dt><dd><a href="tel:<?= e($tel) ?>"><?= e($b['phone']) ?></a></dd><?php endif; ?>
      <?php if (!empty($b['email'])): ?><dt>Email</dt><dd><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a></dd><?php endif; ?>
      <?php if (!empty($b['website'])): ?><dt>Website</dt><dd><a href="<?= e($b['website']) ?>" rel="noopener nofollow" target="_blank"><?= e(preg_replace('~^https?://(www\.)?~', '', rtrim($b['website'], '/'))) ?></a></dd><?php endif; ?>
      <?php if (!empty($b['service_areas'])): ?><dt>Service areas</dt><dd><?= e(implode(', ', $b['service_areas'])) ?></dd><?php endif; ?>
      <?php foreach (($b['social'] ?? []) as $k => $v) if ($v) echo '<dt>' . e(ucfirst($k)) . '</dt><dd><a href="' . e($v) . '" rel="noopener nofollow" target="_blank">' . e($v) . '</a></dd>'; ?>
    </dl>
    <?php if ($has_hours): ?><h3 class="h4">Hours</h3><table class="hours"><?php foreach ($days as $k => $d) if (!empty($hrs[$k])) echo '<tr><th>' . $d . '</th><td>' . e($hrs[$k]) . '</td></tr>'; ?></table><?php endif; ?></div>
    <div class="panel src"><b>Data status:</b> <?= badge($b) ?><?php if (!empty($b['sources'])): ?><p class="small">Sources checked: <?= e($b['sources']) ?></p><?php endif; ?><p class="small">Information shown comes from public sources and may be out of date. Please confirm details with the business. <a href="<?= e(url('contact/')) ?>">Report a correction</a>.</p></div>
    <div class="panel"><h2 class="h3">Send an inquiry</h2><p class="small">Messages go to the directory team, who will help pass your request on.</p>
      <?php if ($r): ?><p class="notice <?= $r['ok'] ? 'ok' : 'err' ?>" role="status"><?= e($r['msg']) ?></p><?php endif; ?>
      <?php if (!$r || !$r['ok']): ?><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="business" value="<?= e($b['slug']) ?>">
      <label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Message<textarea name="message" rows="6" required><?= e($msg0) ?></textarea></label>
      <input class="hp" type="text" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="btn" type="submit">Send inquiry</button></form><?php endif; ?></div>
  </aside>
</div></section>
<?php
$faqs = $b['faqs'] ?? [];
if (!$faqs) { // auto FAQs, built only from fields that are filled in
    if ($sv) $faqs[] = ['q' => 'What services does ' . $b['name'] . ' list?', 'a' => 'According to the information on this profile, ' . $b['name'] . ' lists: ' . implode(', ', $sv) . '.'];
    if ($addr) $faqs[] = ['q' => 'Where is ' . $b['name'] . ' located?', 'a' => $b['name'] . ' is listed at ' . $addr . '.'];
    if (!empty($b['service_areas'])) $faqs[] = ['q' => 'What areas does ' . $b['name'] . ' serve?', 'a' => 'Listed service areas include ' . implode(', ', $b['service_areas']) . '.'];
    if (!empty($b['phone'])) $faqs[] = ['q' => 'How can I contact ' . $b['name'] . '?', 'a' => 'You can call ' . $b['phone'] . (!empty($b['website']) ? ' or visit the business website.' : '.')];
}
if ($faqs): global $PAGE; $fq = []; foreach ($faqs as $f0) $fq[] = ['@type' => 'Question', 'name' => $f0['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f0['a']]]; echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $fq], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'; ?><section class="section alt"><div class="wrap narrow"><h2>Frequently asked questions</h2><?php foreach ($faqs as $f): ?><details class="acc"><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details><?php endforeach; ?></div></section><?php endif; ?>
<?php if ($rel): ?><section class="section"><div class="wrap"><h2 class="h3">Other landscaping businesses in Ocala</h2><div class="grid-3"><?php foreach ($rel as $x) echo biz_card($x); ?></div></div></section><?php endif; ?>
