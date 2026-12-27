<?php
global $PAGE;
$t = theme(); $G = settings()['general']; $l = $t['layout'];
$nav = db_read('navigation', ['header' => [], 'footer' => []]);
$fav = $t['brand']['favicon'];
$logo = $t['brand']['logo'];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?= seo_head() ?>
<?php if ($fav): ?><link rel="icon" href="<?= e(media_url($fav)) ?>"><?php else: ?><link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml"><link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="48x48"><?php endif; ?>
<link rel="apple-touch-icon" href="<?= e(asset('images/apple-touch-icon.png')) ?>"><link rel="manifest" href="<?= e(asset('site.webmanifest')) ?>"><meta name="theme-color" content="#173F32">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="<?= e(fonts_url()) ?>" onload="this.onload=null;this.rel='stylesheet'"><noscript><link rel="stylesheet" href="<?= e(fonts_url()) ?>"></noscript>
<link rel="stylesheet" href="<?= asset_min('css/style.css') ?>">
<?php if (!empty($PAGE['map'])): ?><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css"><?php endif; ?>
<style><?= theme_css() ?></style>
<?php if (preg_match('/^G-[A-Z0-9]{4,15}$/', $G['ga_id'])): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($G['ga_id']) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e($G['ga_id']) ?>');</script>
<?php endif; ?>
</head>
<body class="btn-<?= e($l['button']) ?> hdr-<?= e($l['header']) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap hdr-in">
    <a class="logo" href="<?= e(url('')) ?>" aria-label="<?= e(site_name()) ?> – home">
      <?php if ($logo): ?><img src="<?= e(media_url($logo)) ?>" alt="<?= e(site_name()) ?>" height="40"><?php else: ?>
      <svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true"><path d="M16 29C16 15 21 7 29 4c0 12-5 21-13 25z" fill="var(--sage)"/><path d="M16 29C15 20 11 14 3 12c0 9 4 14 13 17z" fill="var(--forest)"/></svg>
      <span><b><?= e(site_name()) ?></b><small><?= e($t['brand']['tagline']) ?></small></span><?php endif; ?>
    </a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="nav" aria-label="Menu"><span></span><span></span><span></span></button>
    <nav id="nav" class="nav" aria-label="Main">
      <ul><?php foreach ($nav['header'] as $n): ?><li><a<?= stripos($n['url'], 'blog') !== false ? ' class="nav-hl"' : '' ?> href="<?= e(nav_url($n['url'])) ?>"><?= e($n['label']) ?></a></li><?php endforeach; ?></ul>
      <a class="btn btn-sm" href="<?= e(url('find-landscapers/')) ?>"><?= e($t['home']['hero_cta']) ?></a>
    </nav>
  </div>
</header>
<main id="main">
<?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap">
    <div class="foot-grid cols-<?= (int)$l['footer_cols'] ?>">
      <div>
        <a class="logo light" href="<?= e(url('')) ?>"><b><?= e(site_name()) ?></b></a>
        <p style="margin-bottom: 24px;"><?= e($t['footer']['about']) ?></p>
        <div class="footer-cta">
          <p><strong>Are you a local landscaper?</strong></p>
          <a class="btn btn-sm btn-light" href="<?= e(url('submit-listing/')) ?>">Submit your business</a>
        </div>
        <?php if ($G['email'] || $G['phone'] || $G['address']): ?><ul class="plain">
          <?php if ($G['address']): ?><li><?= e($G['address']) ?></li><?php endif; ?>
          <?php if ($G['phone']): ?><li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $G['phone'])) ?>"><?= e($G['phone']) ?></a></li><?php endif; ?>
          <?php if ($G['email']): ?><li><a href="mailto:<?= e($G['email']) ?>"><?= e($G['email']) ?></a></li><?php endif; ?>
        </ul><?php endif; ?>
        <p class="social"><?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X'] as $k => $lbl) if ($G[$k]) echo '<a href="' . e($G[$k]) . '" rel="noopener" target="_blank">' . $lbl . '</a> '; ?></p>
      </div>
      <div><h4>Explore</h4><ul class="plain"><?php foreach ($nav['header'] as $n): ?><li><a href="<?= e(nav_url($n['url'])) ?>"><?= e($n['label']) ?></a></li><?php endforeach; ?></ul></div>
      <?php if ($l['footer_cols'] >= 3): ?><div><h4>Services</h4><ul class="plain"><?php foreach (array_slice(categories(), 0, 8) as $c): ?><li><a href="<?= e(svc_url($c['slug'])) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
      <?php if ($l['footer_cols'] >= 4): ?><div><h4>From the blog</h4><ul class="plain"><?php foreach (array_slice(blog_cats(), 0, 6) as $c): ?><li><a href="<?= e(blog_cat_url($c)) ?>"><?= e($c) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
    </div>
    <div class="foot-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($t['footer']['copyright'] ?: site_name()) ?>. An independent directory – not affiliated with listed businesses.</span><?php if (is_file(ROOT . '/data/stock-credits.json')): ?> <span>Stock photos: <a href="https://pixabay.com" target="_blank" rel="noopener">Pixabay</a></span><?php endif; ?>
      <ul class="plain inline"><?php foreach ($nav['footer'] as $n): ?><li><a href="<?= e(nav_url($n['url'])) ?>"><?= e($n['label']) ?></a></li><?php endforeach; ?></ul>
    </div>
  </div>
</footer>
<?php if (!empty($PAGE['map'])): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script><?php endif; ?>
<script src="<?= asset_min('js/app.js') ?>" defer></script>
</body>
</html>
