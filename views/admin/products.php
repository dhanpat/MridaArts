<div class="head"><h1>Products</h1><a class="btn" href="/admin/products/new">Add a product</a></div>
<form class="find"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Find a product" aria-label="Find a product"><button class="btn ghost">Search</button></form>
<?php if ($products): ?>
<p class="muted">Change prices right here, then save. Tap a name to edit photos, colours and details.</p>
<form method="post" action="/admin/products" data-dirty><?= csrf_field() ?>
<div class="plist"><div class="prow phead" aria-hidden="true"><span></span><span>Product</span><span>Price ₹</span><span>In shop</span><span>On home page</span></div>
<?php foreach ($products as $p): $id = (int) $p['id']; ?>
<div class="prow<?= $p['status'] === 'hidden' ? ' off' : '' ?>">
  <a href="/admin/products/<?= $id ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(img($p['image'])) ?>" alt="" width="54" height="72" loading="lazy"></a>
  <span class="pname"><a href="/admin/products/<?= $id ?>"><?= e($p['name']) ?></a><small><?= e($p['category'] ?? 'No category') ?><?= $p['options'] ? " · {$p['options']} " . e(mb_strtolower($p['option_label'])) . 's' : '' ?><?= $p['stock'] !== null ? " · {$p['stock']} in stock" : '' ?></small></span>
  <label class="pprice"><span>Price ₹</span><input name="price[<?= $id ?>]" inputmode="numeric" maxlength="7" value="<?= (int) $p['price'] ?>" aria-label="Price of <?= e($p['name']) ?>"></label>
  <label class="tick"><input type="checkbox" name="live[<?= $id ?>]"<?= $p['status'] === 'live' ? ' checked' : '' ?> aria-label="Show <?= e($p['name']) ?> in the shop"><span>In shop</span></label>
  <label class="tick"><input type="checkbox" name="featured[<?= $id ?>]"<?= $p['featured'] ? ' checked' : '' ?> aria-label="Show <?= e($p['name']) ?> on the home page"><span>Home page</span></label>
</div>
<?php endforeach ?></div>
<div class="savebar"><button class="btn">Save changes</button></div></form>
<?php else: ?><p class="none"><?= $search !== '' ? 'No product matches that search.' : 'No products yet. Add your first one.' ?></p><?php endif ?>
