<?php
$editing = $match !== null;
$val = static fn(string $k, string $mk) => $old[$k] ?? ($editing ? ($mk === 'match_date' ? str_replace(' ', 'T', substr($match[$mk], 0, 16)) : ($match[$mk] ?? '')) : '');
?>
<p class="eyebrow">ADMIN</p>
<h1><?= $editing ? 'Edit match' : 'Add match' ?></h1>
<?php include __DIR__ . '/_nav.php'; ?>
<section class="card form-card">
  <form method="post" action="<?= e($editing ? url('admin/matches/' . (int) $match['match_id']) : url('admin/matches')) ?>" novalidate data-validate="match">
    <?= Csrf::field() ?>
    <label>Home team
      <input name="home_team" value="<?= e($val('home', 'home_team')) ?>" required minlength="2" maxlength="50">
      <span class="field-error" data-for="home_team"><?= e($errors['home_team'] ?? '') ?></span>
    </label>
    <label>Away team
      <input name="away_team" value="<?= e($val('away', 'away_team')) ?>" required minlength="2" maxlength="50">
      <span class="field-error" data-for="away_team"><?= e($errors['away_team'] ?? '') ?></span>
    </label>
    <label>Match date &amp; time (CAT)
      <input type="datetime-local" name="match_date" value="<?= e($val('date', 'match_date')) ?>" required>
      <span class="field-error" data-for="match_date"><?= e($errors['match_date'] ?? '') ?></span>
    </label>
    <?php if ($editing): ?>
      <fieldset>
        <legend>Result <small>(fill both scores to finish the match and award points; clear both to reopen it)</small></legend>
        <div class="row">
          <label>Home score <input type="number" name="home_score" min="0" max="99" value="<?= e($val('hs', 'home_score')) ?>">
            <span class="field-error" data-for="home_score"><?= e($errors['home_score'] ?? '') ?></span></label>
          <label>Away score <input type="number" name="away_score" min="0" max="99" value="<?= e($val('as', 'away_score')) ?>">
            <span class="field-error" data-for="away_score"><?= e($errors['away_score'] ?? '') ?></span></label>
        </div>
      </fieldset>
    <?php endif; ?>
    <div class="row">
      <button type="submit"><?= $editing ? 'Save changes' : 'Add match' ?></button>
      <a class="btn secondary" href="<?= e(url('admin')) ?>">Cancel</a>
    </div>
  </form>
</section>
