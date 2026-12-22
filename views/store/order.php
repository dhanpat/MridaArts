<?php
$pending = $o['payment_status'] === 'pending' && $o['status'] !== 'cancelled';
$wa = shop_whatsapp(order_message($o));
$stage = ['new' => 0, 'making' => 2, 'shipped' => 3, 'delivered' => 4][$o['status']] ?? 0;
if ($stage < 1 && $o['payment_status'] === 'paid') $stage = 1;
$steps = ['Order placed', $o['payment_status'] === 'paid' ? 'Payment received' : 'Payment pending', 'Being made', 'Shipped', 'Delivered'];
?>
<div class="wrap narrow order">
  <?php if ($new): ?><h1>Thank you, <?= e(strtok($o['name'], ' ')) ?>! One step left</h1><?php else: ?><h1>Order <?= e($o['number']) ?></h1><?php endif ?>
  <?php if ($o['status'] === 'cancelled'): ?>
  <p class="notice">This order was cancelled<?= $o['payment_status'] === 'refunded' ? ' and refunded' : '' ?>. Message us on WhatsApp if you have a question.</p>
  <?php elseif ($pending): ?>
  <div class="paybox">
    <p><span class="pill pending">Payment pending</span> Order <b><?= e($o['number']) ?></b></p>
    <p>Send this order to us on WhatsApp. We’ll reply with a QR code to pay <b><?= rupees($o['total']) ?></b><?= $o['shipping'] === null ? ' plus shipping' : '' ?>, and start making your order once the payment arrives.</p>
    <a class="btn wa-btn full" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?php partial('store/_wa') ?> Send order on WhatsApp</a>
    <p class="fine">Opens a chat with <?= e(setting('whatsapp')) ?> with your order already typed in.</p>
  </div>
  <?php endif ?>
  <?php if ($o['status'] !== 'cancelled'): ?>
  <ol class="track"><?php foreach ($steps as $i => $s): ?><li class="<?= $i <= $stage && !($i === 1 && $pending) ? 'done' : '' ?><?= $i === 1 && $pending ? ' now' : '' ?>"><?= $s ?></li><?php endforeach ?></ol>
  <?php endif ?>
  <?php if ($o['tracking'] !== '' || $o['courier'] !== ''): ?><p class="notice good">Shipped<?= $o['courier'] !== '' ? ' with ' . e($o['courier']) : '' ?><?php if ($o['tracking'] !== ''): ?>. Tracking: <?php if (preg_match('~^https?://~i', $o['tracking'])): ?><a href="<?= e($o['tracking']) ?>" target="_blank" rel="noopener nofollow">follow your parcel</a><?php else: ?><b><?= e($o['tracking']) ?></b><?php endif; endif ?></p><?php endif ?>
  <h2>What you ordered</h2>
  <ul class="lines small"><?php foreach ($items as $i): ?><li><img src="<?= e(img($i['image'] ?: null)) ?>" alt="" width="54" height="72"><div><b><?= e($i['name']) ?></b><p><?= e(trim("{$i['variant']} × {$i['qty']}")) ?></p><?php if ($i['note'] !== ''): ?><p class="note">“<?= e($i['note']) ?>”</p><?php endif ?></div><span class="line-price"><?= rupees($i['price'] * $i['qty']) ?></span></li><?php endforeach ?></ul>
  <?php partial('store/_totals', ['subtotal' => (int) $o['subtotal'], 'shipping' => $o['shipping']]) ?>
  <h2>Delivering to</h2>
  <p><?= e($o['name']) ?><br><?= nl2br(e($o['address'])) ?><br><?= e("{$o['city']}, {$o['state']} – {$o['pincode']}") ?></p>
  <p class="fine">Ordered <?= date('j F Y', strtotime($o['created_at'])) ?>. Keep this page’s link, or use <a href="/track">Track order</a> with your order number and phone number.</p>
</div>
