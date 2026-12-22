<?php $id = (int) $p['id']; $mine = array_filter(explode(',', $p['colours'])); ?>
<p><a href="/admin/products">All products</a></p>
<div class="head"><h1><?= $id ? e($p['name']) : 'Add a product' ?></h1><?php if ($id): ?><a class="btn ghost" href="/product/<?= e($p['slug']) ?>" target="_blank">View in shop</a><?php endif ?></div>
<form method="post" enctype="multipart/form-data" data-dirty data-product><?= csrf_field() ?>
<section class="panel"><h2>Photos</h2>
  <p class="muted">The first photo is the main one. Upright photos look best.</p>
  <ul class="photos" data-photos><?php foreach ($images as $k => $im): ?><li><img src="<?= e(img($im['path'])) ?>" alt="Photo <?= $k + 1 ?>" width="120" height="160"><input type="hidden" name="photo_order[]" value="<?= (int) $im['id'] ?>"><b>Photo <?= $k + 1 ?></b><span><button type="button" data-move="-1" aria-label="Move earlier">←</button><button type="button" data-move="1" aria-label="Move later">→</button></span><label class="tick"><input type="checkbox" name="remove_photo[]" value="<?= (int) $im['id'] ?>"><span>Delete</span></label></li><?php endforeach ?></ul>
  <label class="drop">Add photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-files></label>
  <ul class="photos" data-previews></ul>
</section>
<div class="cols"><div>
<section class="panel"><h2>About it</h2>
  <label>Name<input name="name" required maxlength="150" value="<?= e($p['name']) ?>"></label>
  <?php if ($id): ?><label class="tick"><input type="checkbox" name="new_link" value="1"><span>If I change the name, change the web link too (old links stop working)</span></label><?php endif ?>
  <label>One-line summary<input name="short" maxlength="255" value="<?= e($p['short']) ?>" placeholder="Fine braids with shells and golden coins"></label>
  <label>Description<textarea name="description" rows="6"><?= e($p['description']) ?></textarea></label>
  <label>Details &amp; care <small>Start each line with a dash (-)</small><textarea name="details" rows="6"><?= e($p['details']) ?></textarea></label>
</section>
</div><div>
<section class="panel"><h2>Price &amp; stock</h2>
  <div class="two"><label>Price ₹<input name="price" required inputmode="numeric" maxlength="7" value="<?= e($p['price']) ?>"></label>
  <label>Old price ₹ <small>shown crossed out</small><input name="compare_price" inputmode="numeric" maxlength="7" value="<?= e($p['compare_price']) ?>"></label></div>
  <fieldset><legend>Stock</legend>
    <label class="tick"><input type="radio" name="stock_mode" value="order"<?= $p['stock'] === null ? ' checked' : '' ?>><span>Made to order (never sells out)</span></label>
    <label class="tick"><input type="radio" name="stock_mode" value="count"<?= $p['stock'] !== null ? ' checked' : '' ?>><span>Count pieces:</span> <input class="tiny" name="stock" inputmode="numeric" maxlength="5" value="<?= e($p['stock']) ?>" aria-label="Pieces in stock"></label></fieldset>
</section>
<section class="panel"><h2>Where it shows</h2>
  <label>Category<select name="category_id"><option value="">No category</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $c['id'] == $p['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
  <label class="tick"><input type="checkbox" name="live"<?= $p['status'] === 'live' ? ' checked' : '' ?>><span>Show in the shop</span></label>
  <label class="tick"><input type="checkbox" name="featured"<?= $p['featured'] ? ' checked' : '' ?>><span>Show on the home page</span></label>
  <fieldset><legend>Colours in it <small>for the colour filter</small></legend><div class="cgrid"><?php foreach (COLOURS as $k => $css): ?><label class="tick"><input type="checkbox" name="colours[]" value="<?= $k ?>"<?= in_array($k, $mine, true) ? ' checked' : '' ?>><i style="background:<?= $css ?>"></i><span><?= ucfirst($k) ?></span></label><?php endforeach ?></div></fieldset>
</section>
</div></div>
<section class="panel"><h2>Choices for the customer</h2>
  <p class="muted">Add a row for each colour or size. Leave this empty if there is only one version. New photos can be linked to a colour after you save.</p>
  <label class="short">What are they choosing?<input name="option_label" maxlength="40" value="<?= e($p['option_label']) ?>"></label>
  <div data-variants><?php foreach ($variants as $n => $v) partial('admin/_variant', ['n' => $n, 'v' => $v, 'images' => $images]) ?></div>
  <template data-variant-template><?php partial('admin/_variant', ['n' => '__N__', 'v' => [], 'images' => $images]) ?></template>
  <button type="button" class="btn ghost" data-add-variant>Add a choice</button>
</section>
<div class="savebar"><button class="btn"><?= $id ? 'Save product' : 'Add product' ?></button></div>
</form>
<?php if ($id): ?><form method="post" class="panel quiet" data-confirm="Delete <?= e($p['name']) ?>? This can’t be undone."><?= csrf_field() ?><input type="hidden" name="do" value="delete"><p>To take it off the shop for a while, untick “Show in the shop” instead.</p><button class="btn danger">Delete this product</button></form><?php endif ?>
