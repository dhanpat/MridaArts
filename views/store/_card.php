<?php $c = array_filter(explode(',', $p['colours'])); $from = (int) ($p['from_price'] ?? $p['price']); ?>
<a class="card" href="/product/<?= e($p['slug']) ?>">
  <span class="card-photo">
    <img src="<?= e(img($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="<?= $eager ?? false ? 'eager' : 'lazy' ?>" width="560" height="747">
    <?php if ($p['image2']): ?><img class="alt" src="<?= e(img($p['image2'])) ?>" alt="" loading="lazy" width="560" height="747"><?php endif ?>
    <?php if (sold_out($p)): ?><span class="tag">Sold out</span><?php elseif ($p['compare_price'] > $p['price']): ?><span class="tag sale"><?= round(100 - $p['price'] * 100 / $p['compare_price']) ?>% off</span><?php endif ?>
  </span>
  <span class="card-name"><?= e($p['name']) ?></span>
  <span class="card-foot">
    <span class="price"><?= $p['to_price'] > $from ? 'From ' : '' ?><?= rupees($from) ?><?php if ($p['compare_price'] > $p['price']): ?> <s><?= rupees($p['compare_price']) ?></s><?php endif ?></span>
    <?php if ($p['options'] > 1): ?><span class="n-colours"><?= (int) $p['options'] ?> <?= e(mb_strtolower($p['option_label'])) ?>s</span><?php endif ?>
  </span>
</a>
