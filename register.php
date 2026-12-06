<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    // Server-side validation (the HTML attributes are only a convenience)
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $errors[] = 'Username must be 3–20 letters, numbers or underscores.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            // New accounts are always players; admins are promoted from admin.php
            db_exec(
                "INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'player')",
                [$username, password_hash($password, PASSWORD_DEFAULT)]
            );
            header('Location: login.php?registered=1');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $errors[] = $ex->getCode() === 1062
                ? 'That username is taken.'
                : 'Could not create the account: ' . $ex->getMessage();
        }
    }
}

$title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
  <h1>Create account</h1>
  <?php foreach ($errors as $err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post" action="register.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= e($username) ?>" required minlength="3" maxlength="20"
           pattern="[A-Za-z0-9_]+" autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password">
    <label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password" required minlength="6" autocomplete="new-password">
    <button class="btn" type="submit">Register</button>
  </form>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
