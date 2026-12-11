<p class="eyebrow">RANKINGS</p>
<h1>Leaderboard</h1>
<p class="muted">Updates automatically every 15 seconds.</p>
<div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Player</th><th>Points</th><th>Correct</th><th>Updated</th></tr></thead>
    <tbody id="leaderboard-body">
      <?php foreach ($rows as $r): ?>
        <tr class="<?= Auth::user() && Auth::user()['username'] === $r['username'] ? 'me' : '' ?>">
          <td><?= (int) $r['rank'] ?></td>
          <td><?= e($r['username']) ?></td>
          <td><strong><?= (int) $r['total_points'] ?></strong></td>
          <td><?= (int) $r['correct'] ?> / <?= (int) $r['settled'] ?></td>
          <td><?= e(substr($r['updated_at'], 0, 16)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5">No players yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
