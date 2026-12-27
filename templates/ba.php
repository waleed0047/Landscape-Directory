<div class="ba" style="--pos:50%">
  <?= img($before, 'Before: ' . $title, '', true) ?>
  <?= img($after, 'After: ' . $title, 'ba-after', true) ?>
  <span class="ba-tag l">Before</span><span class="ba-tag r">After</span>
  <span class="ba-line" aria-hidden="true"></span>
  <input class="ba-range" type="range" min="0" max="100" value="50" aria-label="Compare before and after: <?= e($title) ?>">
</div>
