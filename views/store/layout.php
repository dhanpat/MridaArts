<?php
$bagCount = bag_count();
$instagram = 'https://www.instagram.com/' . rawurlencode(ltrim(setting('instagram'), '@')) . '/';
$here = strtok($_SERVER['REQUEST_URI'], '?');
$desc = $description ?? 'Handmade parandis, braided hair ties, clips and brooches with bells, shells and tassels. Made to order in the colours you want.';
$ogImage = base_url() . ($og_image ?? '/assets/og.jpg');
?>
<!doctype html>
<html lang="en-IN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($noindex) || empty($canonical)): ?><meta name="robots" content="noindex">
<?php else: ?><link rel="canonical" href="<?= e(base_url() . $canonical) ?>">
<?php endif ?>
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#c8105f">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700&family=Yatra+One&display=swap">
<link rel="stylesheet" href="<?= asset('css/store.css') ?>">
<script src="<?= asset('js/store.js') ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php if (setting('announcement') !== ''): ?><p class="announce"><?= e(setting('announcement')) ?></p><?php endif ?>
<header class="top">
  <div class="wrap top-row">
    <button class="icon-btn menu-btn" type="button" aria-expanded="false" aria-controls="nav" aria-label="Menu"><svg viewBox="0 0 24 24"><path d="M3 7h18M3 12h18M3 17h18"/></svg></button>
    <a class="brand" href="/" aria-label="Mrida Arts home"><span lang="hi">मृदा</span><small>Mrida Arts</small></a>
    <nav class="nav" id="nav" aria-label="Main">
      <a href="/shop"<?= $here === '/shop' ? ' aria-current="page"' : '' ?>>Shop all</a>
      <?php foreach (rows("SELECT slug, name FROM categories c WHERE EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id AND p.status = 'live') ORDER BY sort, id") as $c): ?>
      <a href="/shop/<?= e($c['slug']) ?>"<?= $here === "/shop/{$c['slug']}" ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
      <?php endforeach ?>
      <a href="/track" class="only-small"<?= $here === '/track' ? ' aria-current="page"' : '' ?>>Track order</a>
      <a href="/page/about" class="only-small">About us</a>
    </nav>
    <div class="top-actions">
      <a class="icon-btn" href="/shop#search" aria-label="Search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/></svg></a>
      <a class="icon-btn bag-btn" href="/bag" aria-label="Your bag"><svg viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.500 10V7a3.500 3.500 0 0 1 7 0v3"/></svg><span class="bag-count" data-bag-count<?= $bagCount ? '' : ' hidden' ?>><?= $bagCount ?></span></a>
    </div>
  </div>
</header>
<main id="main">
<?php foreach (flashes() as [$kind, $msg]): ?><p class="flash <?= e($kind) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
<?= $content ?>
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <p class="brand foot-brand"><span lang="hi">मृदा</span><small>Mrida Arts</small></p>
      <p>Hair accessories and small gifts, made by hand and made to order.</p>
    </div>
    <nav aria-label="Help">
      <a href="/track">Track order</a>
      <a href="/page/shipping">Ordering &amp; shipping</a>
      <a href="/page/returns">Returns &amp; changes</a>
      <a href="/page/privacy">Privacy</a>
    </nav>
    <nav aria-label="Contact">
      <a href="/page/about">About us</a>
      <a href="<?= e(shop_whatsapp('Hi Mrida Arts!')) ?>" rel="noopener" target="_blank">WhatsApp <?= e(setting('whatsapp')) ?></a>
      <a href="<?= e($instagram) ?>" rel="noopener" target="_blank">Instagram @<?= e(ltrim(setting('instagram'), '@')) ?></a>
    </nav>
  </div>
</footer>
<?php if (!in_array($here, ['/checkout', '/bag'], true) && !str_starts_with($here, '/order/')): ?>
<a class="wa-float" href="<?= e(shop_whatsapp(isset($related) ? "Hi! I have a question about {$title}: " . base_url() . $canonical : 'Hi Mrida Arts! I have a question.')) ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"><?php partial('store/_wa') ?></a>
<?php endif ?>
<div class="toast" data-toast role="status" aria-live="polite" hidden></div>
</body>
</html>
