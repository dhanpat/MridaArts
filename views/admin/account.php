<h1>Account</h1><form method="post" class="panel slim"><?= csrf_field() ?><h2>Change password</h2><p class="muted">Signed in as <?= e($admin['username']) ?>.</p>
<input type="hidden" autocomplete="username" value="<?= e($admin['username']) ?>">
<label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
<label>New password <small>At least 10 characters</small><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
<label>New password again<input name="password2" type="password" required minlength="10" autocomplete="new-password"></label>
<button class="btn">Change password</button></form>
