<?php $u = Auth::user(); ?>
<p class="eyebrow">ACCOUNT</p>
<h1>My profile</h1>
<div class="two-col">
  <section class="card">
    <h2>Edit details</h2>
    <form method="post" action="<?= e(url('profile')) ?>" novalidate data-validate="profile">
      <?= Csrf::field() ?>
      <label>Username
        <input name="username" value="<?= e($old['username'] ?? $u['username']) ?>" required minlength="3" maxlength="24">
        <span class="field-error" data-for="username"><?= e($errors['username'] ?? '') ?></span>
      </label>
      <label>Email
        <input type="email" name="email" value="<?= e($old['email'] ?? $u['email']) ?>" required maxlength="100">
        <span class="field-error" data-for="email"><?= e($errors['email'] ?? '') ?></span>
      </label>
      <label>New password <small>(leave blank to keep current)</small>
        <input type="password" name="new_password" autocomplete="new-password">
        <span class="field-error" data-for="new_password"><?= e($errors['new_password'] ?? '') ?></span>
      </label>
      <label>Current password <small>(required to save)</small>
        <input type="password" name="current_password" required autocomplete="current-password">
        <span class="field-error" data-for="current_password"><?= e($errors['current_password'] ?? '') ?></span>
      </label>
      <button class="full" type="submit">Save changes</button>
    </form>
  </section>
  <?php if ($u['role'] === 'user'): ?>
  <section class="card danger-zone">
    <h2>Delete account</h2>
    <p class="muted">Removes your account, predictions and leaderboard entry permanently.</p>
    <form method="post" action="<?= e(url('profile/delete')) ?>" data-confirm="Delete your account permanently?">
      <?= Csrf::field() ?>
      <label>Confirm with your password
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <button class="full danger" type="submit">Delete my account</button>
    </form>
  </section>
  <?php endif; ?>
</div>
