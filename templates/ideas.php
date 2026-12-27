<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1>Landscaping Ideas for Ocala &amp; Central Florida</h1><p class="lead">Practical inspiration for Florida yards, drawn from our articles.</p></div></section>
<section class="section"><div class="wrap">
<?php foreach (['Landscaping Ideas', 'Florida-Friendly Landscaping', 'Outdoor Living', 'Garden Design'] as $cat): $ps = array_values(array_filter(posts(), function ($p) use ($cat) { return $p['category'] === $cat; })); if (!$ps) continue; ?>
<h2 class="h3"><?= e($cat) ?></h2><div class="grid-3"><?php foreach (array_slice($ps, 0, 3) as $p) echo render('post_card', ['p' => $p]); ?></div>
<?php endforeach; ?></div></section>
