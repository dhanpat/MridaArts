<?php $at = strtok($_SERVER['REQUEST_URI'], '?'); $nav = ['/admin' => 'Today', '/admin/orders' => 'Orders', '/admin/products' => 'Products', '/admin/categories' => 'Categories', '/admin/website' => 'Website', '/admin/account' => 'Account']; ?>
<!doctype html>
<html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title><?= e($title) ?> | Mrida Arts admin</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><script src="<?= asset('js/admin.js') ?>" defer></script></head>
<body>
<header class="side">
  <a class="logo" href="/admin">मृदा <small>admin</small></a>
  <nav aria-label="Admin"><?php foreach ($nav as $href => $label): ?><a href="<?= $href ?>"<?= $at === $href || ($href !== '/admin' && str_starts_with($at, "$href/")) ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach ?></nav>
  <div class="side-end"><a href="/" target="_blank">View shop</a><form method="post" action="/admin/logout"><?= csrf_field() ?><button class="link">Sign out</button></form></div>
</header>
<main>
<?php foreach (flashes() as [$kind, $msg]): ?><p class="flash <?= e($kind) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
<?= $content ?>
</main></body></html>
