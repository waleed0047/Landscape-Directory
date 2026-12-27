<?php $m = settings()['map']; $radii = array_filter(array_map('intval', explode(',', $m['radii']))); $cm = categories(); ?>
<div class="dirmap layout-<?= e($m['layout']) ?><?= $m['sidebar'] ? '' : ' no-side' ?>" id="dirmap" data-api="<?= e(url('api/businesses')) ?>" data-lat="<?= (float)$m['lat'] ?>" data-lng="<?= (float)$m['lng'] ?>" data-zoom="<?= (int)$m['zoom'] ?>" data-tiles="<?= e($m['tiles']) ?>" data-attr="<?= e($m['attribution']) ?>" data-maxzoom="<?= (int)$m['maxzoom'] ?>" data-marker="<?= e(clean_hex($m['marker'], '#173F32')) ?>">
  <form class="map-filters" onsubmit="return false" role="search">
    <?php if ($m['f_search']): ?><label class="sr">Search by name</label><input type="search" id="m-q" placeholder="Search businesses by name"><?php endif; ?>
    <?php if ($m['f_service']): ?><label class="sr">Service</label><select id="m-cat"><option value="">All services</option><?php foreach ($cm as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
    <?php if ($m['f_location']): ?><label class="sr">City or location</label><input type="search" id="m-loc" placeholder="City, ZIP or area"><?php endif; ?>
    <?php if ($m['f_distance'] && $radii): ?><label class="sr">Distance</label><select id="m-dist"><option value="">Any distance</option><?php foreach ($radii as $r): ?><option value="<?= $r ?>">Within <?= $r ?> miles</option><?php endforeach; ?></select><button type="button" class="btn btn-sm btn-ghost" id="m-geo">Use my location</button><?php endif; ?>
  </form>
  <div class="map-tabs" role="tablist"><button type="button" data-show="list" class="on">List</button><button type="button" data-show="map">Map</button></div>
  <div class="map-body" style="--mh:<?= (int)$m['height'] ?>px">
    <aside class="map-list" aria-label="Business list"><p class="map-count" id="m-count" aria-live="polite">Loading businesses…</p><div id="m-list"><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div></div></aside>
    <div class="map-pane"><div id="map" aria-label="Map of Ocala landscaping businesses"></div><p class="map-note" id="m-note" hidden></p></div>
  </div>
</div>
