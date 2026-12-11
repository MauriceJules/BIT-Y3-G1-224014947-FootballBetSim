<p class="eyebrow">ADMIN</p>
<h1>Manage matches</h1>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="stats">
  <div class="card stat"><strong><?= (int) $stats['users'] ?></strong><span>Users</span></div>
  <div class="card stat"><strong><?= (int) $stats['matches'] ?></strong><span>Matches</span></div>
  <div class="card stat"><strong><?= (int) $stats['predictions'] ?></strong><span>Predictions</span></div>
</div>
<p><a class="btn" href="<?= e(url('admin/matches/create')) ?>">+ Add match</a></p>
<div class="table-wrap">
  <table>
    <thead><tr><th>Match</th><th>Date (CAT)</th><th>Status</th><th>Record result</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($matches as $m): ?>
      <tr>
        <td><?= e($m['home_team']) ?> – <?= e($m['away_team']) ?></td>
        <td><?= e(substr($m['match_date'], 0, 16)) ?></td>
        <td><span class="badge <?= e($m['status']) ?>"><?= e(strtoupper($m['status'])) ?></span><?= $m['status'] === 'finished' ? ' ' . e($m['home_score'] . '–' . $m['away_score']) : '' ?></td>
        <td>
          <form class="row small" method="post" action="<?= e(url('admin/matches/' . (int) $m['match_id'] . '/result')) ?>" data-validate="result">
            <?= Csrf::field() ?>
            <input type="number" name="home_score" min="0" max="99" required value="<?= e($m['home_score'] ?? '') ?>" aria-label="Home score">
            <span>–</span>
            <input type="number" name="away_score" min="0" max="99" required value="<?= e($m['away_score'] ?? '') ?>" aria-label="Away score">
            <button class="secondary" type="submit"><?= $m['status'] === 'finished' ? 'Correct' : 'Save' ?></button>
          </form>
        </td>
        <td class="actions">
          <a class="btn small secondary" href="<?= e(url('admin/matches/' . (int) $m['match_id'] . '/edit')) ?>">Edit</a>
          <form class="inline" method="post" action="<?= e(url('admin/matches/' . (int) $m['match_id'] . '/delete')) ?>" data-confirm="Delete this match and all its predictions?">
            <?= Csrf::field() ?><button class="small danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$matches): ?><tr><td colspan="5">No matches yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
