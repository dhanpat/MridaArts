<!doctype html>
<html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title><?= e($title) ?> | Mrida Arts admin</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"></head>
<body class="bare"><main class="signin"><p class="logo">मृदा <small>Mrida Arts admin</small></p>
<?php foreach (flashes() as [$kind, $msg]): ?><p class="flash <?= e($kind) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
<?= $content ?></main></body></html>
