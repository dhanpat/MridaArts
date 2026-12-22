<?php
$base = $category ? "/shop/{$category['slug']}" : '/shop';
$link = fn(array $change) => $base . (($s = http_build_query(array_filter(array_merge(['q' => $search, 'colour' => $colour, 'sort' => $sort], $change)))) ? "?$s" : '');
?>
<div class="wrap shop">
  <h1><?= e($heading) ?></h1>
  <?php if ($category && $category['blurb']): ?><p class="lede"><?= e($category['blurb']) ?></p><?php endif ?>
  <form class="search" id="search" action="/shop" role="search">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search parandi, bells, kids…" aria-label="Search the shop">
    <button class="btn small">Search</button>
  </form>
  <nav class="chips" aria-label="Categories">
    <a href="/shop"<?= $category ? '' : ' aria-current="true"' ?>>All</a>
    <?php foreach ($categories as $c): ?><a href="/shop/<?= e($c['slug']) ?>"<?= $category && $category['id'] === $c['id'] ? ' aria-current="true"' : '' ?>><?= e($c['name']) ?></a><?php endforeach ?>
  </nav>
  <div class="filters">
    <div class="shades mini" role="group" aria-label="Filter by colour">
      <?php foreach (COLOURS as $name => $css): ?><a href="<?= e($link(['colour' => $colour === $name ? '' : $name])) ?>" title="<?= ucfirst($name) ?>" aria-label="<?= ucfirst($name) ?>"<?= $colour === $name ? ' aria-current="true"' : '' ?>><i style="background:<?= $css ?>"></i></a><?php endforeach ?>
    </div>
    <form action="<?= e($base) ?>" class="sort" data-autosubmit>
      <?php foreach (['q' => $search, 'colour' => $colour] as $k => $v): if ($v !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; endforeach ?>
      <label>Sort <select name="sort"><?php foreach (['' => 'Favourites first', 'new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low'] as $k => $l): ?><option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
      <noscript><button class="btn small">Sort</button></noscript>
    </form>
  </div>
  <p class="count"><?= count($products) ?> <?= count($products) === 1 ? 'piece' : 'pieces' ?><?= $colour ? ' in ' . e($colour) : '' ?><?php if ($colour || $search): ?> · <a href="<?= e($base) ?>">Clear filters</a><?php endif ?></p>
  <?php if ($products): ?>
  <div class="grid"><?php foreach ($products as $i => $p) partial('store/_card', ['p' => $p, 'eager' => $i < 4]) ?></div>
  <?php else: ?>
  <div class="empty"><h2>Nothing here in that combination</h2><p>We can probably still make it. Tell us what you had in mind.</p>
  <a class="btn" href="<?= e(shop_whatsapp('Hi! I was looking for ' . trim("$colour $search") . ' on your website. Can you make it?')) ?>" target="_blank" rel="noopener">Ask on WhatsApp</a> <a class="btn ghost" href="/shop">See all pieces</a></div>
  <?php endif ?>
</div>
