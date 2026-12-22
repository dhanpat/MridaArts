<div class="vrow" data-variant>
  <input type="hidden" name="variant[<?= $n ?>][id]" value="<?= (int) ($v['id'] ?? 0) ?>">
  <label>Name<input name="variant[<?= $n ?>][name]" maxlength="80" value="<?= e($v['name'] ?? '') ?>" placeholder="Pink"></label>
  <label>Price ₹ <small>if different</small><input name="variant[<?= $n ?>][price]" inputmode="numeric" maxlength="7" value="<?= e($v['price'] ?? '') ?>"></label>
  <label>Photo<select name="variant[<?= $n ?>][image_id]"><option value="">None</option><?php foreach ($images as $k => $im): ?><option value="<?= (int) $im['id'] ?>"<?= ($v['image_id'] ?? null) == $im['id'] ? ' selected' : '' ?>>Photo <?= $k + 1 ?></option><?php endforeach ?></select></label>
  <label class="tick"><input type="checkbox" name="variant[<?= $n ?>][available]"<?= ($v['available'] ?? 1) ? ' checked' : '' ?>><span>Available</span></label>
  <button type="button" class="link danger" data-remove-variant>Remove</button>
</div>
