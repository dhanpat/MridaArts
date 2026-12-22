<h1>Create your login</h1><p>You’ll use this to manage orders, products and prices. This page closes once your login is made.</p>
<?php if ($error): ?><p class="flash bad" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/setup"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($key) ?>">
<label>Username<input name="username" required minlength="3" autocomplete="username" autocapitalize="none" value="<?= e(post('username', 60)) ?>"></label>
<label>Password <small>At least 10 characters</small><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
<label>Password again<input name="password2" type="password" required minlength="10" autocomplete="new-password"></label>
<button class="btn">Create login</button></form>
