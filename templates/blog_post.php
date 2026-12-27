<?php
$html = str_replace('{{url}}', url(''), $p['content']); $toc = [];
$html = preg_replace_callback('/<h([23])>(.*?)<\/h\1>/is', function ($m) use (&$toc) { $id = slugify(strip_tags($m[2])); $toc[] = [$m[1], $id, strip_tags($m[2])]; return '<h' . $m[1] . ' id="' . e($id) . '">' . $m[2] . '</h' . $m[1] . '>'; }, $html);
$u = abs_url('blog/' . $p['slug'] . '/'); $G = settings()['general'];
?>
<article>
<header class="page-hero"><div class="wrap narrow"><?= breadcrumbs() ?><p class="eyebrow"><a href="<?= e(blog_cat_url($p['category'])) ?>"><?= e($p['category']) ?></a></p><h1><?= e($p['title']) ?></h1>
<p class="meta">By <a href="<?= e(url('about/')) ?>"><?= e($p['author'] ?: $G['author']) ?></a> · <time datetime="<?= e(substr($p['date'], 0, 10)) ?>"><?= e(date('F j, Y', strtotime($p['date']))) ?></time><?php if (!empty($p['updated']) && substr($p['updated'], 0, 10) !== substr($p['date'], 0, 10)): ?> · Updated <time datetime="<?= e(substr($p['updated'], 0, 10)) ?>"><?= e(date('F j, Y', strtotime($p['updated']))) ?></time><?php endif; ?> · <?= reading_time($p['content']) ?> min read</p></div></header>
<div class="wrap narrow">
<?php if ($pi = post_img($p)): ?><figure class="post-hero"><?= img($pi, $p['title'], '', false) ?></figure><?php endif; ?>
<?php if (count($toc) >= 3): ?><nav class="toc" aria-label="Table of contents"><b>In this article</b><ol><?php foreach ($toc as $t) echo '<li class="l' . $t[0] . '"><a href="#' . e($t[1]) . '">' . e($t[2]) . '</a></li>'; ?></ol></nav><?php endif; ?>
<div class="prose"><?= $html ?></div>
<?php $ps = post_services($p); if ($ps): ?><aside class="svc-links"><h2 class="h3">Need help with this?</h2><p>Find local pros in Ocala:</p><ul class="tags big"><?php foreach ($ps as $sv) echo '<li><a href="' . e(svc_url($sv['slug'])) . '">' . e($sv['name']) . '</a></li>'; ?><li><a href="<?= e(url('find-landscapers/')) ?>">All landscapers</a></li></ul></aside><?php endif; ?>
<aside class="idea-send reveal"><h2 class="h3">Like this idea? Ask a local landscaper to build it</h2>
<ol class="steps"><li>Copy the link or the ready-made message</li><li>Pick a landscaper from the list or map</li><li>Send it through their contact details</li></ol>
<div class="copyrow"><input type="text" readonly id="idea-url" value="<?= e($u) ?>" aria-label="Article link"><button type="button" class="btn btn-sm" data-copy="#idea-url">Copy link</button></div>
<textarea readonly rows="4" id="idea-msg" aria-label="Message to send"><?= e('Hi, I found this landscaping idea: ' . $p['title'] . ' – ' . $u . "\n\nCan you build something like this for my yard? Please tell me what you would need to give me a quote.") ?></textarea>
<p><button type="button" class="btn btn-sm btn-ghost" data-copy="#idea-msg">Copy message</button></p>
<p class="btnrow"><a class="btn" href="<?= e(url('find-landscapers/?idea=' . urlencode($p['slug']))) ?>">Browse landscapers</a><a class="btn btn-ghost" href="<?= e(url('explore-the-map/?idea=' . urlencode($p['slug']))) ?>">Find on the map</a></p></aside>
<?php if (!empty($p['tags'])): ?><p class="chips"><?php foreach ($p['tags'] as $tg) echo '<a href="' . e(url('blog/?tag=' . urlencode($tg))) . '">#' . e($tg) . '</a>'; ?></p><?php endif; ?>
<p class="share">Share: <a rel="noopener" target="_blank" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($u) ?>">Facebook</a> · <a rel="noopener" target="_blank" href="https://twitter.com/intent/tweet?url=<?= urlencode($u) ?>&amp;text=<?= urlencode($p['title']) ?>">X</a> · <a rel="noopener" target="_blank" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($u) ?>">LinkedIn</a> · <a href="mailto:?subject=<?= rawurlencode($p['title']) ?>&amp;body=<?= rawurlencode($u) ?>">Email</a></p>
</div></article>
<?php if ($rel): ?><section class="section alt"><div class="wrap"><h2 class="h3">Related articles</h2><div class="grid-3"><?php foreach ($rel as $x) echo render('post_card', ['p' => $x]); ?></div></div></section><?php endif; ?>
