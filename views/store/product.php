<?php
$out = sold_out($p);
$position = array_flip(array_column($images, 'id'));
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'description' => $p['short'], 'brand' => ['@type' => 'Brand', 'name' => 'Mrida Arts'],
    'image' => array_map(fn($i) => base_url() . img($i['path'], 1200), $images),
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (int) $p['price'], 'url' => base_url() . "/product/{$p['slug']}", 'availability' => 'https://schema.org/' . ($out ? 'OutOfStock' : ($p['stock'] === null ? 'MadeToOrder' : 'InStock'))]];
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/shop">Shop</a><?php if ($p['category']): ?> / <a href="/shop/<?= e($p['category_slug']) ?>"><?= e($p['category']) ?></a><?php endif ?></nav>
  <div class="product">
    <div class="gallery">
      <div class="slides" data-slides tabindex="0" aria-label="Photos of <?= e($p['name']) ?>">
        <?php foreach ($images ?: [['path' => null]] as $i => $im): ?><img src="<?= e(img($im['path'], 1200)) ?>" alt="<?= e($p['name']) ?>, photo <?= $i + 1 ?>" width="1080" height="1440"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>><?php endforeach ?>
      </div>
      <?php if (count($images) > 1): ?><div class="thumbs" data-thumbs><?php foreach ($images as $i => $im): ?><button type="button" data-go="<?= $i ?>" aria-label="Photo <?= $i + 1 ?>"<?= $i ? '' : ' aria-current="true"' ?>><img src="<?= e(img($im['path'])) ?>" alt="" loading="lazy" width="56" height="75"></button><?php endforeach ?></div><?php endif ?>
    </div>
    <div class="buy">
      <h1><?= e($p['name']) ?></h1>
      <p class="lede"><?= e($p['short']) ?></p>
      <p class="price big"><span data-price><?= rupees($variants[0]['price'] ?? $p['price']) ?></span><?php if ($p['compare_price'] > $p['price']): ?> <s><?= rupees($p['compare_price']) ?></s><?php endif ?></p>
      <?php if ($out): ?>
      <p class="notice">This piece is sold out. Ask us on WhatsApp and we’ll tell you if we can make another.</p>
      <?php else: ?>
      <form action="/bag" method="post" data-add>
        <?= csrf_field() ?><input type="hidden" name="do" value="add"><input type="hidden" name="product" value="<?= (int) $p['id'] ?>">
        <?php if ($variants): ?>
        <fieldset class="options"><legend><?= e($p['option_label']) ?></legend>
          <?php foreach ($variants as $i => $v): ?><label><input type="radio" name="variant" value="<?= (int) $v['id'] ?>" required<?= count($variants) === 1 ? ' checked' : '' ?> data-price="<?= rupees($v['price'] ?? $p['price']) ?>"<?= isset($position[$v['image_id']]) ? ' data-photo="' . $position[$v['image_id']] . '"' : '' ?>><span><?= e($v['name']) ?></span></label><?php endforeach ?>
        </fieldset>
        <?php endif ?>
        <label class="field">Want it changed? <small>Optional</small>
          <input name="note" maxlength="300" placeholder="Other colours, a length, a date you need it by">
        </label>
        <div class="buy-row">
          <span class="qty"><button type="button" data-step="-1" aria-label="One less">−</button><input name="qty" type="number" value="1" min="1" max="<?= max_qty($p) ?>" aria-label="Quantity" inputmode="numeric"><button type="button" data-step="1" aria-label="One more">+</button></span>
          <button class="btn grow">Add to bag</button>
        </div>
        <button class="btn ghost full" name="then" value="checkout">Buy now</button>
      </form>
      <?php endif ?>
      <a class="ask" href="<?= e(shop_whatsapp("Hi! I have a question about {$p['name']}: " . base_url() . "/product/{$p['slug']}")) ?>" target="_blank" rel="noopener"><?php partial('store/_wa') ?> Ask about this piece on WhatsApp</a>
      <ul class="plain">
        <li><?= $p['stock'] === null ? 'Made to order, ready to ship in ' . e(setting('lead_time')) : ((int) $p['stock'] <= 3 && !$out ? 'Only ' . (int) $p['stock'] . ' left' : ($out ? 'Sold out' : 'In stock')) ?></li>
        <li>Pay by QR code on WhatsApp after you order</li>
        <li><?php $fee = shipping_for((int) $p['price']); echo $fee === null ? 'Shipping cost is confirmed on WhatsApp before you pay' : ($fee === 0 ? 'Free shipping' : 'Shipping ' . rupees($fee) . (setting('free_shipping_over') !== '' ? ', free over ' . rupees(setting('free_shipping_over')) : '')) ?></li>
      </ul>
      <div class="prose"><?= prose($p['description']) ?></div>
      <?php if (trim($p['details'])): ?><details open><summary>Details &amp; care</summary><div class="prose"><?= prose($p['details']) ?></div></details><?php endif ?>
      <details><summary>Ordering &amp; shipping</summary><div class="prose"><?= prose(setting('page_shipping')) ?></div></details>
    </div>
  </div>
  <?php if ($related): ?><section class="block"><h2>Goes well with</h2><div class="grid"><?php foreach ($related as $r) partial('store/_card', ['p' => $r]) ?></div></section><?php endif ?>
</div>
