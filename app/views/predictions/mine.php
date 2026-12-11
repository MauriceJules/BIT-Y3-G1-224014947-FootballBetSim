<p class="eyebrow">ACCOUNT</p>
<h1>My predictions</h1>
<p class="muted">Total points: <strong><?= (int) $total ?></strong></p>
<div class="table-wrap">
  <table>
    <thead><tr><th>Match</th><th>Date (CAT)</th><th>My pick</th><th>Result</th><th>Points</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $open = FootballMatch::isOpen($r); ?>
      <tr>
        <td><?= e($r['home_team']) ?> – <?= e($r['away_team']) ?></td>
        <td><?= e(substr($r['match_date'], 0, 16)) ?></td>
        <td><?= e(outcome_label($r['predicted_outcome'])) ?></td>
        <td><?= $r['status'] === 'finished' ? e($r['home_score'] . '–' . $r['away_score']) : 'Pending' ?></td>
        <td><?php if ($r['status'] === 'finished'): ?><span class="<?= (int) $r['points'] > 0 ? 'won' : 'lost' ?>"><?= (int) $r['points'] ?></span><?php else: ?>—<?php endif; ?></td>
        <td>
          <?php if ($open): ?>
            <a class="btn small secondary" href="<?= e(url('/')) ?>">Change</a>
            <form class="inline" method="post" action="<?= e(url('my-predictions/' . (int) $r['prediction_id'] . '/delete')) ?>" data-confirm="Withdraw this prediction?">
              <?= Csrf::field() ?><button class="small secondary" type="submit">Withdraw</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6">No predictions yet. <a href="<?= e(url('/')) ?>">Pick a match</a>.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
