<?php $cm = categories(); $params = array_filter(['q' => $q, 'cat' => $cat, 'loc' => $loc, 'sort' => $sort, 'view' => $view, 'idea' => get('idea')]); ?>
<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1><?= e($ttl) ?></h1><p class="lead"><?= count($f) ?> business<?= count($f) === 1 ? '' : 'es' ?> found. Listings are marked verified, partially verified or unverified based on the sources checked.</p></div></section>
<?php if ($ix = idea_ctx()): ?><div class="wrap"><p class="notice ok">Sending idea: <b><?= e($ix['title']) ?></b> – open any landscaper's profile and the message will be pre-filled. <a href="<?= e(url('blog/' . $ix['slug'] . '/')) ?>">Back to the idea</a></p></div><?php endif; ?>
<section class="section"><div class="wrap">
<form class="filters" method="get" action="<?= e(url('find-landscapers/')) ?>" role="search">
  <label class="sr" for="fq">Business name</label><input id="fq" type="search" name="q" value="<?= e($q) ?>" placeholder="Business name">
  <label class="sr" for="fc">Service</label><select id="fc" name="cat"><option value="">All services</option><?php foreach ($cm as $c): ?><option value="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <label class="sr" for="fl">Location</label><input id="fl" type="search" name="loc" value="<?= e($loc) ?>" placeholder="City, ZIP or area">
  <label class="sr" for="fs">Sort</label><select id="fs" name="sort"><option value="az">Name A–Z</option><option value="za"<?= $sort === 'za' ? ' selected' : '' ?>>Name Z–A</option></select>
  <input type="hidden" name="view" value="<?= e($view) ?>"><input type="hidden" name="idea" value="<?= e(get('idea')) ?>"><button class="btn" type="submit">Search</button>
  <span class="viewsw"><a href="?<?= e(http_build_query(array_merge($params, ['view' => 'grid']))) ?>"<?= $view === 'grid' ? ' class="on"' : '' ?>>Grid</a><a href="?<?= e(http_build_query(array_merge($params, ['view' => 'list']))) ?>"<?= $view === 'list' ? ' class="on"' : '' ?>>List</a></span>
</form>
<?php if ($feat && !$q && !$cat && !$loc && $pg === 1): ?><h2 class="h3">Featured businesses</h2><div class="grid-3"><?php foreach (array_slice($feat, 0, 3) as $x) echo biz_card($x); ?></div><h2 class="h3">All businesses</h2><?php endif; ?>
<?php if ($items): ?><div class="<?= $view === 'list' ? 'stack' : 'grid-3' ?>"><?php foreach ($items as $x) echo biz_card($x, $view === 'list'); ?></div><?= pager($pg, $np, $params) ?>
<?php else: ?><div class="empty"><h3>No businesses match your search</h3><p>Try removing a filter, or <a href="<?= e(url('submit-listing/')) ?>">submit a business</a> we may have missed.</p></div><?php endif; ?>
<div class="blog-cta reveal"><h2 class="h3">Need ideas before you hire?</h2><p>Browse landscaping ideas and guides for Ocala yards.</p><a class="btn btn-ghost" href="<?= e(url('blog/')) ?>">Explore landscaping ideas</a></div></div></section>
