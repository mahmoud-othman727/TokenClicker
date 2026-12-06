<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $row = db_row(
        'SELECT id, username, password_hash, role FROM users WHERE username = ?',
        [trim($_POST['username'] ?? '')]
    );

    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'role' => $row['role']];
        header('Location: game.php');
        exit;
    }
    $error = 'Wrong username or password.';
}

$title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
  <h1>Log in</h1>
  <?php if (isset($_GET['registered'])): ?><p class="notice" role="status">Account created. You can log in now.</p><?php endif; ?>
  <?php if ($error): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="username">Username</label>
    <input id="username" name="username" required autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button class="btn" type="submit">Log in</button>
  </form>
  <p>No account yet? <a href="register.php">Register</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
