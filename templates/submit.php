<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1>Submit Your Landscaping Business</h1><p class="lead">Submissions are reviewed before publishing and are labelled <em>unverified</em> until we confirm the details.</p></div></section>
<section class="section"><div class="wrap narrow">
<?php if ($r): ?><p class="notice <?= $r['ok'] ? 'ok' : 'err' ?>" role="status"><?= e($r['msg']) ?></p><?php endif; ?>
<?php if (!$r || !$r['ok']): ?><form method="post" class="form"><?= csrf_field() ?>
<fieldset><legend>Your contact details</legend><label>Your name<input name="name" required value="<?= e(post('name')) ?>"></label><label>Your email<input type="email" name="email" required value="<?= e(post('email')) ?>"></label></fieldset>
<fieldset><legend>Business details</legend><label>Business name<input name="biz_name" required value="<?= e(post('biz_name')) ?>"></label>
<label>Street address<input name="address" value="<?= e(post('address')) ?>"></label><label>City<input name="city" value="<?= e(post('city', 'Ocala')) ?>"></label>
<label>Phone<input name="phone" value="<?= e(post('phone')) ?>"></label><label>Website<input name="website" placeholder="https://" value="<?= e(post('website')) ?>"></label>
<label>Services offered<input name="services" placeholder="e.g. lawn care, irrigation" value="<?= e(post('services')) ?>"></label>
<label>Short description<textarea name="description" rows="5"><?= e(post('description')) ?></textarea></label></fieldset>
<input class="hp" type="text" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
<button class="btn" type="submit">Submit for review</button></form><?php endif; ?>
</div></section>
