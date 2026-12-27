<?php $G = settings()['general']; ?>
<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><p class="eyebrow">Ocala, Florida</p><h1><?= e($ttl) ?></h1><p class="lead"><?= e($c['description']) ?></p></div></section>
<section class="section"><div class="wrap">
<div class="prose svc-intro"><p><?= e($c['intro'] ?? '') ?></p><?php if (!empty($c['intro2'])): ?><p><?= e($c['intro2']) ?></p><?php endif; ?></div>
<h2 class="h3"><?= e($c['name']) ?> businesses in Ocala</h2>
<?php if ($bl): ?><div class="grid-3"><?php foreach ($bl as $x) echo biz_card($x); ?></div>
<?php else: ?><div class="empty"><h3>No businesses listed for this service yet</h3><p>Know one? <a href="<?= e(url('submit-listing/')) ?>">Submit a business</a> or <a href="<?= e(url('find-landscapers/')) ?>">browse all landscapers</a>.</p></div><?php endif; ?>
<p><a class="btn btn-ghost" href="<?= e(url('explore-the-map/')) ?>">See landscapers on the map</a></p>
<?php if (!empty($c['faqs'])): ?><h2 class="h3">Frequently asked questions</h2><div class="narrow-left"><?php foreach ($c['faqs'] as $f): ?><details class="acc"><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details><?php endforeach; ?></div><?php endif; ?>
<?php if ($rel): ?><h2 class="h3">Related articles</h2><div class="grid-3"><?php foreach (array_slice($rel, 0, 3) as $p) echo render('post_card', ['p' => $p]); ?></div><?php endif; ?>
<h2 class="h3">Other services</h2><ul class="tags big"><?php foreach (categories() as $o) if ($o['slug'] !== $c['slug']) echo '<li><a href="' . e(svc_url($o['slug'])) . '">' . e($o['name']) . '</a></li>'; ?></ul>
</div></section>
