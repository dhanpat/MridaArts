<?php
$first = strtok($o['name'], ' ');
$link = base_url() . "/order/{$o['token']}";
$amount = rupees($o['total']);
$messages = [
    'pay' => ['Ask for payment', "Hi $first! Thank you for order *{$o['number']}* from Mrida Arts.\n\nTotal to pay: *$amount*" . ($o['shipping'] === null ? ' (plus shipping)' : '') . "\nI'm sending the QR code here. Please share a screenshot once you have paid, and we'll start making your order."],
    'paid' => ['Confirm payment', "Hi $first! We've received your payment of $amount for order *{$o['number']}*. We're starting on it now, and it should be ready in " . setting('lead_time') . ".\n\nFollow your order: $link"],
    'shipped' => ['Say it has shipped', "Hi $first! Your Mrida Arts order *{$o['number']}* is on its way" . ($o['courier'] !== '' ? " with {$o['courier']}" : '') . '.' . ($o['tracking'] !== '' ? "\nTracking: {$o['tracking']}" : '') . "\n\n$link"],
];
$quick = null;
if ($o['status'] !== 'cancelled') {
    $quick = $o['payment_status'] === 'pending' ? ['Mark as paid', ['payment_status' => 'paid']]
        : ([ 'new' => ['Start making', ['status' => 'making']], 'making' => ['Mark as shipped', ['status' => 'shipped']], 'shipped' => ['Mark as delivered', ['status' => 'delivered']]][$o['status']] ?? null);
}
$suggest = $o['payment_status'] === 'pending' ? 'pay' : (in_array($o['status'], ['shipped', 'delivered'], true) ? 'shipped' : 'paid');
?>
<p><a href="/admin/orders">All orders</a></p>
<div class="head"><h1>Order <?= e($o['number']) ?></h1><span class="pills"><i class="pill p-<?= e($o['payment_status']) ?>"><?= PAYMENT_STATUSES[$o['payment_status']] ?></i><i class="pill s-<?= e($o['status']) ?>"><?= ORDER_STATUSES[$o['status']] ?></i></span></div>
<p class="muted">Placed <?= date('j F Y, g:i a', strtotime($o['created_at'])) ?></p>
<div class="cols">
<div>
  <section class="panel next">
    <?php if ($quick): ?><form method="post"><?= csrf_field() ?><?php foreach ($quick[1] as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= $v ?>"><?php endforeach ?><button class="btn big"><?= $quick[0] ?></button></form><?php endif ?>
    <div class="msgs"><?php foreach ($messages as $k => [$label, $text]): ?><a class="btn <?= $k === $suggest ? 'wa' : 'ghost' ?>" href="<?= e(whatsapp($o['phone'], $text)) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?></div>
    <p class="muted">These open WhatsApp with the message typed in for <?= e($first) ?>. Add your QR photo there and press send.</p>
  </section>
  <section class="panel"><h2>To make</h2>
    <ul class="items"><?php foreach ($items as $i): ?><li><img src="<?= e(img($i['image'] ?: null)) ?>" alt="" width="60" height="80"><div><b><?= e($i['name']) ?></b><?php if ($i['variant'] !== ''): ?><br><?= e($i['variant']) ?><?php endif ?><br><?= (int) $i['qty'] ?> × <?= rupees($i['price']) ?><?php if ($i['note'] !== ''): ?><p class="cnote"><?= e($i['note']) ?></p><?php endif ?></div><b><?= rupees($i['price'] * $i['qty']) ?></b></li><?php endforeach ?></ul>
    <dl class="sums"><div><dt>Items</dt><dd><?= rupees($o['subtotal']) ?></dd></div><div><dt>Shipping</dt><dd><?= $o['shipping'] === null ? 'Not set yet' : rupees($o['shipping']) ?></dd></div><div class="sum"><dt>Total</dt><dd><?= $amount ?></dd></div></dl>
    <?php if ($o['note'] !== ''): ?><p class="cnote"><b>Customer’s note:</b> <?= e($o['note']) ?></p><?php endif ?>
  </section>
</div>
<div>
  <section class="panel"><h2>Send to</h2>
    <p data-copy-text><?= e($o['name']) ?><br><?= nl2br(e($o['address'])) ?><br><?= e("{$o['city']}, {$o['state']} – {$o['pincode']}") ?><br>Phone: <?= e($o['phone']) ?></p>
    <p class="row"><button class="btn ghost" type="button" data-copy>Copy address</button> <a class="btn ghost" href="tel:+91<?= e($o['phone']) ?>">Call</a></p>
    <?php if ($o['email'] !== ''): ?><p><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></p><?php endif ?>
    <p><a href="<?= e("/order/{$o['token']}") ?>" target="_blank">See what the customer sees</a></p>
  </section>
  <form class="panel" method="post"><?= csrf_field() ?><h2>Update order</h2>
    <label>Payment<select name="payment_status"><?php foreach (PAYMENT_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $o['payment_status'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
    <label>Order<select name="status"><?php foreach (ORDER_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $o['status'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
    <label>Shipping cost, ₹ <small>Added to the total. Enter 0 for free</small><input name="shipping" inputmode="numeric" maxlength="6" value="<?= e($o['shipping']) ?>"></label>
    <label>Courier<input name="courier" maxlength="80" value="<?= e($o['courier']) ?>" placeholder="India Post, DTDC…"></label>
    <label>Tracking number or link<input name="tracking" maxlength="120" value="<?= e($o['tracking']) ?>"></label>
    <label>Private note <small>Only you see this</small><textarea name="admin_note" rows="3"><?= e($o['admin_note']) ?></textarea></label>
    <button class="btn">Save order</button>
  </form>
</div></div>
