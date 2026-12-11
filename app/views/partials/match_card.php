<?php /** @var array $m  @var ?array $u */
$open = FootballMatch::isOpen($m);
$mine = $m['my_prediction'] ?? null;
?>
<article class="match-card" data-match-id="<?= (int) $m['match_id'] ?>">
  <div class="match-meta">
    <span class="badge <?= e($m['status']) ?>"><?= e(strtoupper($m['status'])) ?></span>
    <span><?= e(substr($m['match_date'], 0, 16)) ?> CAT</span>
  </div>
  <div class="teams">
    <div><?= e($m['home_team']) ?></div>
    <strong><?= $m['status'] === 'finished' ? e($m['home_score'] . ' – ' . $m['away_score']) : 'VS' ?></strong>
    <div><?= e($m['away_team']) ?></div>
  </div>
  <?php if ($open && $u && $u['role'] === 'user'): ?>
    <form class="predict-form" method="post" action="<?= e(url('predict/' . (int) $m['match_id'])) ?>" data-match-id="<?= (int) $m['match_id'] ?>">
      <?= Csrf::field() ?>
      <div class="market-label">YOUR PREDICTION</div>
      <div class="outcomes">
        <?php foreach (['home' => 'Home win', 'draw' => 'Draw', 'away' => 'Away win'] as $k => $label): ?>
          <label><input type="radio" name="outcome" value="<?= $k ?>" required <?= $mine === $k ? 'checked' : '' ?>><span><?= $label ?></span></label>
        <?php endforeach; ?>
      </div>
      <button class="full" type="submit"><?= $mine ? 'Update prediction' : 'Submit prediction' ?></button>
      <p class="predict-msg muted" aria-live="polite"></p>
    </form>
  <?php elseif ($open && $u): ?>
    <p class="muted">Admins record results from the <a href="<?= e(url('admin')) ?>">admin panel</a>.</p>
  <?php elseif ($open): ?>
    <p class="muted"><a href="<?= e(url('login')) ?>">Log in</a> to predict this match.</p>
  <?php elseif ($m['status'] === 'finished'): ?>
    <p class="result">Result recorded<?= $mine ? ' · you picked ' . e(outcome_label($mine)) . ' · ' . ((int) $m['my_points'] > 0 ? '+' . (int) $m['my_points'] . ' pts' : '0 pts') : '' ?></p>
  <?php else: ?>
    <p class="muted">Predictions closed · awaiting result<?= $mine ? ' · you picked ' . e(outcome_label($mine)) : '' ?></p>
  <?php endif; ?>
</article>
