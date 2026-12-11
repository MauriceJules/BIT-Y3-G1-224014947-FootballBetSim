<p class="eyebrow">ADMIN</p>
<h1>Leaderboard rows</h1>
<?php include __DIR__ . '/_nav.php'; ?>
<form method="post" action="<?= e(url('admin/leaderboard/recalculate')) ?>" class="row">
  <?= Csrf::field() ?>
  <button type="submit">Recalculate from predictions</button>
  <span class="muted">Re-creates missing rows and recomputes every total.</span>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Board ID</th><th>Player</th><th>Total points</th><th>Updated</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int) $r['board_id'] ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= (int) $r['total_points'] ?></td>
        <td><?= e(substr($r['updated_at'], 0, 16)) ?></td>
        <td>
          <form class="inline" method="post" action="<?= e(url('admin/leaderboard/' . (int) $r['board_id'] . '/delete')) ?>" data-confirm="Remove this leaderboard row?">
            <?= Csrf::field() ?><button class="small danger" type="submit">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">No rows.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
