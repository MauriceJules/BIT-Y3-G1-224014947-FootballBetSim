<p class="eyebrow">ADMIN</p>
<h1>All predictions</h1>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="table-wrap">
  <table>
    <thead><tr><th>ID</th><th>Player</th><th>Match</th><th>Pick</th><th>Points</th><th>Submitted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int) $r['prediction_id'] ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= e($r['home_team']) ?> – <?= e($r['away_team']) ?></td>
        <td><?= e(outcome_label($r['predicted_outcome'])) ?></td>
        <td><?= $r['status'] === 'finished' ? (int) $r['points'] : '—' ?></td>
        <td><?= e(substr($r['submitted_at'], 0, 16)) ?></td>
        <td>
          <form class="inline" method="post" action="<?= e(url('admin/predictions/' . (int) $r['prediction_id'] . '/delete')) ?>" data-confirm="Delete this prediction?">
            <?= Csrf::field() ?><button class="small danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No predictions yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
