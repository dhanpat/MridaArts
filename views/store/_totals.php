<dl class="totals">
  <div><dt>Items</dt><dd><?= rupees($subtotal) ?></dd></div>
  <div><dt>Shipping</dt><dd><?= $shipping === null ? 'Confirmed on WhatsApp' : ((int) $shipping ? rupees($shipping) : 'Free') ?></dd></div>
  <div class="sum"><dt>Total<?= $shipping === null ? ' before shipping' : '' ?></dt><dd><?= rupees($subtotal + (int) $shipping) ?></dd></div>
</dl>
