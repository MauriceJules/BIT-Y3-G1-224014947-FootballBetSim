<p class="eyebrow">ADMIN</p>
<h1>Users</h1>
<?php include __DIR__ . '/_nav.php'; $me = Auth::user(); ?>
<div class="table-wrap">
  <table>
    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Predictions</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $x): $self = (int) $x['user_id'] === (int) $me['user_id']; ?>
      <tr>
        <td><?= (int) $x['user_id'] ?></td>
        <td><?= e($x['username']) ?><?= $self ? ' (you)' : '' ?></td>
        <td><?= e($x['email']) ?></td>
        <td><span class="badge <?= $x['role'] === 'admin' ? 'finished' : 'scheduled' ?>"><?= e($x['role']) ?></span></td>
        <td><?= (int) $x['prediction_count'] ?></td>
        <td><?= e(substr($x['created_at'], 0, 10)) ?></td>
        <td class="actions">
          <?php if (!$self): ?>
            <form class="inline" method="post" action="<?= e(url('admin/users/' . (int) $x['user_id'] . '/role')) ?>">
              <?= Csrf::field() ?>
              <input type="hidden" name="role" value="<?= $x['role'] === 'admin' ? 'user' : 'admin' ?>">
              <button class="small secondary" type="submit"><?= $x['role'] === 'admin' ? 'Make user' : 'Make admin' ?></button>
            </form>
            <form class="inline" method="post" action="<?= e(url('admin/users/' . (int) $x['user_id'] . '/delete')) ?>" data-confirm="Delete this user and all their predictions?">
              <?= Csrf::field() ?><button class="small danger" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
