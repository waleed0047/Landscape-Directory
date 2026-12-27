<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1><?= e($p['title']) ?></h1></div></section>
<section class="section"><div class="wrap narrow prose"><?= str_replace('{{url}}', url(''), $p['content']) ?></div></section>
