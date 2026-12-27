<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1>Contact Us</h1><p class="lead">Questions, corrections or partnership ideas? Send us a message.</p></div></section>
<section class="section"><div class="wrap narrow">
<?php if ($pg && $pg['content']): ?><div class="prose"><?= $pg['content'] ?></div><?php endif; ?>
<?php if ($r): ?><p class="notice <?= $r['ok'] ? 'ok' : 'err' ?>" role="status"><?= e($r['msg']) ?></p><?php endif; ?>
<?php if (!$r || !$r['ok']): ?><form method="post" class="form"><?= csrf_field() ?>
<label>Name<input name="name" required maxlength="120" value="<?= e(post('name')) ?>"></label>
<label>Email<input type="email" name="email" required value="<?= e(post('email')) ?>"></label>
<label>Phone (optional)<input name="phone" value="<?= e(post('phone')) ?>"></label>
<label>Message<textarea name="message" rows="6" required maxlength="3000"><?= e(post('message')) ?></textarea></label>
<input class="hp" type="text" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
<button class="btn" type="submit">Send message</button></form><?php endif; ?>
</div></section>
