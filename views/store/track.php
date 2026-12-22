<div class="wrap narrow">
  <h1>Track your order</h1>
  <p class="lede">You’ll find the order number, like MA1024, in your WhatsApp message to us.</p>
  <?php if ($error): ?><p class="flash bad inline" role="alert"><?= e($error) ?></p><?php endif ?>
  <form action="/track" method="post"><?= csrf_field() ?>
    <label class="field">Order number<input name="number" required maxlength="20" value="<?= e(post('number', 20)) ?>" autocomplete="off"></label>
    <label class="field">Phone number<input name="phone" type="tel" required maxlength="16" value="<?= e(post('phone', 20)) ?>" autocomplete="tel"></label>
    <button class="btn full">Find my order</button>
  </form>
</div>
