<h1>Today</h1>
<dl class="stats">
  <a href="/admin/orders?show=unpaid"><dt>Waiting for payment</dt><dd><?= $waitingCount ?></dd></a>
  <a href="/admin/orders?show=make"><dt>Paid, to make or ship</dt><dd><?= $toMakeCount ?></dd></a>
  <div><dt>Paid orders in <?= date('F') ?></dt><dd><?= rupees($paidMonth) ?></dd></div>
  <div><dt>Orders in <?= date('F') ?></dt><dd><?= $ordersMonth ?></dd></div>
</dl>
<section><h2>Send these customers the payment QR</h2>
<?php if ($waiting): ?><div class="olist"><?php foreach ($waiting as $o) partial('admin/_order_row', ['o' => $o]) ?></div><?php else: ?><p class="none">No orders are waiting for payment.</p><?php endif ?></section>
<section><h2>Make and ship</h2>
<?php if ($toMake): ?><div class="olist"><?php foreach ($toMake as $o) partial('admin/_order_row', ['o' => $o]) ?></div><?php else: ?><p class="none">Nothing to make right now. Orders appear here once you mark them paid.</p><?php endif ?></section>
<?php if ($lowStock): ?><section><h2>Running low</h2><ul class="simple"><?php foreach ($lowStock as $p): ?><li><a href="/admin/products/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a>: <?= (int) $p['stock'] ?> left</li><?php endforeach ?></ul></section><?php endif ?>
