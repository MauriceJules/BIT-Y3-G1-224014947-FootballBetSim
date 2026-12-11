<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <meta name="base-url" content="<?= e(url('')) ?>">
  <title><?= e($title) ?> · Football Betting Simulation</title>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<?php $u = Auth::user(); ?>
<header class="site-header">
  <a class="brand" href="<?= e(url('/')) ?>">⚽ Football Betting Simulation</a>
  <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="main-nav">☰</button>
  <nav id="main-nav" class="main-nav">
    <a href="<?= e(url('/')) ?>">Matches</a>
    <a href="<?= e(url('leaderboard')) ?>">Leaderboard</a>
    <?php if ($u): ?>
      <?php if ($u['role'] === 'admin'): ?>
        <a href="<?= e(url('admin')) ?>">Admin</a>
      <?php else: ?>
        <a href="<?= e(url('my-predictions')) ?>">My predictions</a>
      <?php endif; ?>
      <a href="<?= e(url('profile')) ?>"><?= e($u['username']) ?></a>
      <form method="post" action="<?= e(url('logout')) ?>" class="inline"><?= Csrf::field() ?><button class="link" type="submit">Log out</button></form>
    <?php else: ?>
      <a href="<?= e(url('login')) ?>">Log in</a>
      <a class="btn small" href="<?= e(url('register')) ?>">Create account</a>
    <?php endif; ?>
  </nav>
</header>
<main>
  <?php foreach (pull_flash() as $f): ?>
    <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="site-footer">Educational simulation · No real money · Points only.</footer>
</body>
</html>
