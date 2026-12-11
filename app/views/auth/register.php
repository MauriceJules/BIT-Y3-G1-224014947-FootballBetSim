<div class="auth-wrap"><section class="auth-card">
  <p class="eyebrow">NEW PLAYER</p>
  <h1>Create account</h1>
  <form method="post" action="<?= e(url('register')) ?>" novalidate data-validate="register">
    <?= Csrf::field() ?>
    <label>Username
      <input name="username" value="<?= e($old['username'] ?? '') ?>" required minlength="3" maxlength="24" autocomplete="username">
      <span class="field-error" data-for="username"><?= e($errors['username'] ?? '') ?></span>
    </label>
    <label>Email
      <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="100" autocomplete="email">
      <span class="field-error" data-for="email"><?= e($errors['email'] ?? '') ?></span>
    </label>
    <label>Password
      <input type="password" name="password" required minlength="8" autocomplete="new-password">
      <span class="field-error" data-for="password"><?= e($errors['password'] ?? '') ?></span>
    </label>
    <label>Confirm password
      <input type="password" name="password_confirm" required autocomplete="new-password">
      <span class="field-error" data-for="password_confirm"><?= e($errors['password_confirm'] ?? '') ?></span>
    </label>
    <button class="full" type="submit">Create account</button>
  </form>
  <p class="muted">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
</section></div>
