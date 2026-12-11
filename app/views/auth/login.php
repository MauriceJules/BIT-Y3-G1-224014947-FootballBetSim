<div class="auth-wrap"><section class="auth-card">
  <p class="eyebrow">PLAYER LOGIN</p>
  <h1>Welcome back</h1>
  <?php if ($error): ?><div class="flash danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('login')) ?>" novalidate data-validate="login">
    <?= Csrf::field() ?>
    <label>Username
      <input name="username" value="<?= e($old['username'] ?? '') ?>" required autocomplete="username">
      <span class="field-error" data-for="username"></span>
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
      <span class="field-error" data-for="password"></span>
    </label>
    <button class="full" type="submit">Log in</button>
  </form>
  <p class="muted">New here? <a href="<?= e(url('register')) ?>">Create an account</a></p>
</section></div>
