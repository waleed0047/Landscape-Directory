<article class="pcard reveal"><a class="pcard-img" href="<?= e(url('blog/' . $p['slug'] . '/')) ?>" tabindex="-1" aria-hidden="true"><?= img(post_img($p), $p['title']) ?></a>
<div class="pcard-body"><p class="meta"><span class="cat"><?= e($p['category']) ?></span> · <time datetime="<?= e(substr($p['date'], 0, 10)) ?>"><?= e(date('M j, Y', strtotime($p['date']))) ?></time></p>
<h3><a href="<?= e(url('blog/' . $p['slug'] . '/')) ?>"><?= e($p['title']) ?></a></h3><p class="muted"><?= e(excerpt($p['excerpt'] ?: $p['content'], 140)) ?></p>
<a class="more" href="<?= e(url('blog/' . $p['slug'] . '/')) ?>">Read More →</a></div></article>
