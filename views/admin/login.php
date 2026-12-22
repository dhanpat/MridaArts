<h1>Sign in</h1>
<?php if ($error): ?><p class="flash bad" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/login"><?= csrf_field() ?>
<label>Username<input name="username" required autocomplete="username" autocapitalize="none" value="<?= e(post('username', 60)) ?>"></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
<button class="btn">Sign in</button></form>
