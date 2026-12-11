<section class="auth-card center">
  <p class="eyebrow">ERROR <?= (int) $code ?></p>
  <h1><?= e($title) ?></h1>
  <p class="muted"><?= e($msg) ?></p>
  <a class="btn" href="<?= e(url('/')) ?>">Back to matches</a>
</section>
