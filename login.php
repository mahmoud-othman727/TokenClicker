<?php
  require_once __DIR__.'/includes/auth.php'; // requires current session information
  require_once __DIR__.'/includes/db.php'; // requires db connection

  $error = '';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') { // if user tries to log in
    $row = db_row('SELECT id, username, password, role FROM users WHERE username = ?', [trim($_POST['username'])]);

    if ($row && $row['password'] === ($_POST['password'])) { // if query returns something and password matches, allow login
      $_SESSION['user'] = ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']]; // tell cookie to store user info
      header('Location: game.php'); // redirect user to game.php
      exit;
    }
    $error = 'Wrong username or password.';
  }

  $title = 'Log in';
  require __DIR__.'/includes/header.php';
?>

<section class="card narrow">
  <h1>Log in</h1>
  <?php if (isset($_GET['registered'])): ?>
    <p class="notice" role="status">Account created. You can log in now.</p>
  <?php endif; ?>

  <?php if ($error): ?>
    <p class="alert"><?php echo e($error); ?>
  </p><?php endif; ?>
  
  <form method="post" action="login.php">
    <label for="username">Username</label>
    <input id="username" name="username" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p>No account yet? <a href="register.php">Register</a></p>
</section>

<?php require __DIR__.'/includes/footer.php'; ?>
