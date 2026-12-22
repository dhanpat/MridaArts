<h1>Website</h1>
<form method="post" enctype="multipart/form-data" data-dirty><?= csrf_field() ?>
<div class="cols"><div>
<section class="panel"><h2>Contact</h2>
  <label>WhatsApp number for orders<input name="whatsapp" required inputmode="tel" maxlength="16" value="<?= e(setting('whatsapp')) ?>"></label>
  <label>Instagram username<input name="instagram" maxlength="100" value="<?= e(setting('instagram')) ?>"></label>
  <label>Email me about new orders <small>Optional</small><input name="notify_email" type="email" maxlength="150" value="<?= e(setting('notify_email')) ?>"></label></section>
<section class="panel"><h2>Shipping</h2>
  <label>Shipping charge, ₹ <small>Leave empty to confirm it on WhatsApp. Enter 0 for free</small><input name="shipping_fee" inputmode="numeric" maxlength="6" value="<?= e(setting('shipping_fee')) ?>"></label>
  <label>Free shipping on orders over, ₹ <small>Leave empty for none</small><input name="free_shipping_over" inputmode="numeric" maxlength="6" value="<?= e(setting('free_shipping_over')) ?>"></label>
  <label>Time to make an order<input name="lead_time" maxlength="40" value="<?= e(setting('lead_time')) ?>"></label></section>
</div><div>
<section class="panel"><h2>Home page</h2>
  <label>Message at the very top <small>Leave empty to hide</small><input name="announcement" maxlength="160" value="<?= e(setting('announcement')) ?>"></label>
  <label>Headline<input name="hero_title" required maxlength="120" value="<?= e(setting('hero_title')) ?>"></label>
  <label>Text below it<textarea name="hero_text" rows="2" maxlength="250"><?= e(setting('hero_text')) ?></textarea></label>
  <div class="heropic"><img src="<?= e(img(setting('hero_image'))) ?>" alt="Current home page photo" width="90" height="120"><label>Change the photo<input type="file" name="hero" accept="image/jpeg,image/png,image/webp" data-files></label></div></section>
</div></div>
<section class="panel"><h2>Information pages</h2><p class="muted">Leave an empty line between paragraphs. Start a line with # for a heading, or with a dash (-) for a list.</p>
<?php foreach (['page_about' => 'About', 'page_shipping' => 'Ordering & shipping', 'page_returns' => 'Returns & changes', 'page_privacy' => 'Privacy'] as $k => $l): ?><label><?= e($l) ?><textarea name="<?= $k ?>" rows="8"><?= e(setting($k)) ?></textarea></label><?php endforeach ?></section>
<div class="savebar"><button class="btn">Save website</button></div></form>
