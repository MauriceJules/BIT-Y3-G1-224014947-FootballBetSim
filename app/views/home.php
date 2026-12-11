<section class="hero">
  <div>
    <p class="eyebrow">PREDICT · SCORE · CLIMB</p>
    <h1>Predict the result.<br>Top the leaderboard.</h1>
    <p>Pick home win, draw or away win. Each correct prediction earns <?= (int) config('points_correct') ?> points once the admin records the final score.</p>
  </div>
  <div class="ball" aria-hidden="true">⚽</div>
</section>

<div class="section-head">
  <div><p class="eyebrow">MATCH CENTRE</p><h2>Fixtures</h2></div>
  <form class="search-form" method="get" action="<?= e(url('/')) ?>" role="search">
    <input type="search" id="match-search" name="q" value="<?= e($q) ?>" placeholder="Search a team…" aria-label="Search matches by team" autocomplete="off">
    <select name="status" id="match-status" aria-label="Filter by status">
      <option value="">All</option>
      <option value="scheduled" <?= $status === 'scheduled' ? 'selected' : '' ?>>Upcoming</option>
      <option value="finished" <?= $status === 'finished' ? 'selected' : '' ?>>Finished</option>
    </select>
    <button type="submit" class="secondary">Search</button>
  </form>
</div>

<p id="search-info" class="muted" aria-live="polite"></p>
<div class="match-grid" id="match-grid">
  <?php foreach ($matches as $m) { $u = Auth::user(); include APP_PATH . '/views/partials/match_card.php'; } ?>
  <?php if (!$matches): ?><p class="empty">No matches found.</p><?php endif; ?>
</div>
