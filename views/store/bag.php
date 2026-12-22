<div class="wrap narrow">
  <h1>Your bag</h1>
  <?php if (!$bag['lines']): ?>
  <div class="empty"><p>Your bag is empty. The Royal Parandi and Ghungroo hair ties are a good place to start.</p><a class="btn" href="/shop">Shop all pieces</a></div>
  <?php else: ?>
  <ul class="lines">
    <?php foreach ($bag['lines'] as $l): ?>
    <li>
      <a href="/product/<?= e($l['slug']) ?>"><img src="<?= e(img($l['image'])) ?>" alt="" width="84" height="112"></a>
      <div>
        <a class="line-name" href="/product/<?= e($l['slug']) ?>"><?= e($l['name']) ?></a>
        <?php if ($l['variant'] !== ''): ?><p><?= e($l['variant']) ?></p><?php endif ?>
        <?php if ($l['note'] !== ''): ?><p class="note">“<?= e($l['note']) ?>”</p><?php endif ?>
        <div class="line-actions">
          <form action="/bag" method="post" data-autosubmit><?= csrf_field() ?><input type="hidden" name="do" value="qty"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
            <span class="qty"><button type="button" data-step="-1" aria-label="One less">−</button><input name="qty" type="number" value="<?= $l['qty'] ?>" min="1" max="<?= max_qty($l) ?>" aria-label="Quantity of <?= e($l['name']) ?>" inputmode="numeric"><button type="button" data-step="1" aria-label="One more">+</button></span>
            <noscript><button class="link">Update</button></noscript></form>
          <form action="/bag" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>"><button class="link">Remove</button></form>
        </div>
      </div>
      <b class="line-price"><?= rupees($l['price'] * $l['qty']) ?></b>
    </li>
    <?php endforeach ?>
  </ul>
  <?php partial('store/_totals', ['subtotal' => $bag['subtotal'], 'shipping' => shipping_for($bag['subtotal'])]) ?>
  <a class="btn full" href="/checkout">Continue to delivery details</a>
  <p class="center"><a href="/shop">Keep shopping</a></p>
  <?php endif ?>
</div>
