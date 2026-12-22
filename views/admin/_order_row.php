<a class="orow" href="/admin/orders/<?= (int) $o['id'] ?>">
  <b><?= e($o['number']) ?></b><span class="who"><?= e($o['name']) ?><small><?= e($o['city']) ?> · <?= date('j M, g:i a', strtotime($o['created_at'])) ?></small></span>
  <span class="pills"><?php if ($o['status'] !== 'cancelled'): ?><i class="pill p-<?= e($o['payment_status']) ?>"><?= PAYMENT_STATUSES[$o['payment_status']] ?></i><?php endif ?><i class="pill s-<?= e($o['status']) ?>"><?= ORDER_STATUSES[$o['status']] ?></i></span>
  <b class="amt"><?= rupees($o['total']) ?></b></a>
