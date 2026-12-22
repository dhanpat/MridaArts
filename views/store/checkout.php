<?php
$field = function (string $k, string $label, string $attrs = '', string $hint = '') use ($old, $errors) { ?>
<label class="field<?= isset($errors[$k]) ? ' bad' : '' ?>"><?= $label ?><?php if ($hint): ?> <small><?= $hint ?></small><?php endif ?>
  <input name="<?= $k ?>" value="<?= e($old[$k] ?? '') ?>" <?= $attrs ?><?= isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '' ?>>
  <?php if (isset($errors[$k])): ?><span class="err" id="err-<?= $k ?>"><?= e($errors[$k]) ?></span><?php endif ?></label>
<?php } ?>
<div class="wrap checkout">
  <form action="/checkout" method="post" class="checkout-form" data-once>
    <h1>Where should we send it?</h1>
    <?php if ($errors): ?><p class="flash bad inline" role="alert">Please check the <?= count($errors) === 1 ? 'highlighted detail' : count($errors) . ' highlighted details' ?> below.</p><?php endif ?>
    <?= csrf_field() ?>
    <?php $field('name', 'Full name', 'required maxlength="100" autocomplete="name"') ?>
    <?php $field('phone', 'WhatsApp number', 'required type="tel" maxlength="16" autocomplete="tel" inputmode="tel" placeholder="98765 43210"', 'We’ll send the payment QR here') ?>
    <?php $field('email', 'Email', 'type="email" maxlength="150" autocomplete="email"', 'Optional') ?>
    <label class="field<?= isset($errors['address']) ? ' bad' : '' ?>">Address
      <textarea name="address" rows="3" required maxlength="500" autocomplete="street-address" placeholder="House or flat, street, area, landmark"><?= e($old['address'] ?? '') ?></textarea>
      <?php if (isset($errors['address'])): ?><span class="err"><?= e($errors['address']) ?></span><?php endif ?></label>
    <div class="two">
      <?php $field('pincode', 'PIN code', 'required maxlength="7" autocomplete="postal-code" inputmode="numeric"') ?>
      <?php $field('city', 'City or town', 'required maxlength="100" autocomplete="address-level2"') ?>
    </div>
    <label class="field<?= isset($errors['state']) ? ' bad' : '' ?>">State
      <select name="state" required autocomplete="address-level1"><option value="">Choose your state</option><?php foreach (STATES as $s): ?><option<?= ($old['state'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach ?></select>
      <?php if (isset($errors['state'])): ?><span class="err"><?= e($errors['state']) ?></span><?php endif ?></label>
    <label class="field">Note for us <small>Optional</small><textarea name="note" rows="2" maxlength="500" placeholder="Gift message, date you need it by…"><?= e($old['note'] ?? '') ?></textarea></label>
    <label class="hp" aria-hidden="true">Website <input name="website" tabindex="-1" autocomplete="off"></label>
    <button class="btn full">Place order · <?= rupees($bag['subtotal'] + (int) $shipping) ?><?= $shipping === null ? ' + shipping' : '' ?></button>
    <p class="fine">You don’t pay now. After you place the order, send it to us on WhatsApp and we’ll reply with a payment QR code.</p>
  </form>
  <aside class="summary">
    <h2>Your order</h2>
    <ul class="lines small"><?php foreach ($bag['lines'] as $l): ?><li><img src="<?= e(img($l['image'])) ?>" alt="" width="54" height="72"><div><b><?= e($l['name']) ?></b><p><?= e(trim("{$l['variant']} × {$l['qty']}")) ?></p></div><span class="line-price"><?= rupees($l['price'] * $l['qty']) ?></span></li><?php endforeach ?></ul>
    <?php partial('store/_totals', ['subtotal' => $bag['subtotal'], 'shipping' => $shipping]) ?>
    <a href="/bag">Change bag</a>
  </aside>
</div>
