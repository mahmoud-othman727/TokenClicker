<?php
require_once __DIR__ . '/includes/auth.php'; // grab current user information 
require_once __DIR__ . '/includes/db.php'; // establish db connection
require_admin(); // normal user cant access

$me  = (int)current_user()['id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $id = (int)$_POST['id'];

    if ($action === 'set_role' && $id !== $me) {
        $role = $_POST['role'];
        db_run('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
        $msg = 'Role updated.';
    } 
    elseif ($action === 'delete_user' && $id !== $me) {
        db_run('DELETE FROM users WHERE id = ?', [$id]); // cascades to saves + upgrades
        $msg = 'User deleted.';
    } 
    elseif ($action === 'reset_user') {
        db_run('DELETE FROM user_upgrades WHERE user_id = ?', [$id]);
        db_run('UPDATE game_state SET tokens = 0, run_generated = 0, total_generated = 0, rebirths = 0 WHERE user_id = ?', [$id]);
        $msg = 'Progress reset.';
    } 
    elseif ($action === 'update_upgrade') {
        $cost  = max(1, (int)($_POST['base_cost'] ?? 1));
        $power = max(0.1, (float)($_POST['power'] ?? 1));
        db_run('UPDATE upgrades SET base_cost = ?, power = ? WHERE id = ?', [$cost, $power, $id]);
        $msg = 'Upgrade updated.';
    } 
    else $msg = 'You cannot do that to your own account.'; // can't run change role or delete user on your own account
}

$users = db_all(
    'SELECT u.id, u.username, u.role, COALESCE(g.rebirths, 0) AS rebirths, COALESCE(g.total_generated, 0) AS total_generated
     FROM users u 
     LEFT JOIN game_state g ON g.user_id = u.id 
     ORDER BY u.id'
);
$upgrades = db_all(
    'SELECT u.id, u.name, u.base_cost, u.power, c.name AS category,
            COALESCE(SUM(uu.total_bought), 0) AS bought
     FROM upgrades u 
     JOIN categories c ON c.id = u.category_id
     LEFT JOIN user_upgrades uu ON uu.upgrade_id = u.id
     GROUP BY u.id, c.id, c.name ORDER BY c.id, u.base_cost'
);

$title = 'Admin';
require __DIR__ . '/includes/header.php';
?>

<h1>Admin dashboard</h1>
<?php if ($msg): ?>
  <p class="notice" role="status"><?php echo e($msg); ?></p> <!-- if there's a message, print it -->
<?php endif; ?>

<section class="card" aria-labelledby="users-title">
  <h2 id="users-title">Users</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Username</th><th>Role</th><th>Rebirths</th><th>Total generated</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): // note: <?= is same as <?php echo.. ?>
        <tr>
          <td><?= e($u['username']) ?></td>
          <td><?= e($u['role']) ?></td>
          <td><?= $u['rebirths'] ?></td>
          <td><?= (float)round($u['total_generated'],1) ?></td>
          <td class="actions">
            <form method="post">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn btn-small" name="action" value="reset_user" type="submit">Reset progress</button>
              <?php if ($u['id'] !== $me): ?>
                <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'player' : 'admin' ?>">
                <button class="btn btn-small" name="action" value="set_role" type="submit">
                  Make <?= $u['role'] === 'admin' ? 'player' : 'admin' ?></button>
                <button class="btn btn-small btn-danger" name="action" value="delete_user" type="submit"
                        onclick="return confirm('Delete this user?')">Delete</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card" aria-labelledby="up-title">
  <h2 id="up-title">Upgrades</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Upgrade</th><th>Category</th><th>Base cost</th><th>Power per level</th><th>Bought (all players)</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($upgrades as $u): $f = 'f'.$u['id']; ?>
        <tr>
          <td><?= e($u['name']) ?></td>
          <td><?= e($u['category']) ?></td>
          <td><input form="<?= $f ?>" name="base_cost" type="number" min="1" value="<?= $u['base_cost'] ?>" aria-label="Base cost of <?= e($u['name']) ?>"></td>
          <td><input form="<?= $f ?>" name="power" type="number" min="0.1" step="any" value="<?= e($u['power']) ?>" aria-label="Power of <?= e($u['name']) ?>"></td>
          <td><?= $u['bought'] ?></td>
          <td>
            <form id="<?= $f ?>" method="post">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn btn-small" name="action" value="update_upgrade" type="submit">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
