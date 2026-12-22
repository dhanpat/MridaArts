<div class="head"><h1>Orders</h1><a class="btn ghost" href="/admin/orders.csv">Download as spreadsheet</a></div>
<form class="find"><input type="hidden" name="show" value="<?= e($filter) ?>"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Order number, name, phone or city" aria-label="Search orders"><button class="btn">Search</button></form>
<nav class="tabs"><?php foreach (ORDER_FILTERS as $k => [$l]): ?><a href="/admin/orders?show=<?= $k ?>"<?= $filter === $k ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></nav>
<?php if ($orders): ?><div class="olist"><?php foreach ($orders as $o) partial('admin/_order_row', ['o' => $o]) ?></div>
<?php if ($pages > 1): $u = fn($n) => '/admin/orders?' . e(http_build_query(['show' => $filter, 'q' => $search, 'page' => $n])); ?><p class="pager"><?php if ($page > 1): ?><a href="<?= $u($page - 1) ?>">Newer</a><?php endif ?> Page <?= $page ?> of <?= $pages ?> <?php if ($page < $pages): ?><a href="<?= $u($page + 1) ?>">Older</a><?php endif ?></p><?php endif ?>
<?php else: ?><p class="none">No orders here<?= $search !== '' ? ' match that search' : ' yet' ?>.</p><?php endif ?>
