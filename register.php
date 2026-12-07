<?php
require_once __DIR__.'/includes/auth.php'; // required session information
require_once __DIR__.'/includes/db.php'; // required db connection (if doesnt exist)

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // if user submits registration form
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    // check if username and password meet requirements
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) $errors[] = 'Username must be 3-20 letters, numbers or underscores.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) { // if account information is valid
        try {
            // new accounts are always players; admins are promoted from admin.php
            db_run("INSERT INTO users (username, password, role) VALUES (?, ?, 'player')", [$username, $password]); // add account to db
            header('Location: login.php?registered=1'); // redirect user to login page (with registered set to true)
            exit;
        } catch (mysqli_sql_exception $ex) {
            $errors[] = 'Could not create the account: '.$ex->getMessage(); // print error message 
        }
        
    }
}

$title = 'Register';
require __DIR__ . '/includes/header.php'; // add header for the html frontend
?>
<section class="card narrow">
  <h1>Create account</h1>
  <form method="post" action="register.php">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?php echo e($username); ?>">

    <label for="password">Password</label>
    <input id="password" name="password" type="password">
    
    <label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password">
    
    <?php foreach ($errors as $err): ?> 
        <p class="alert"><?php echo e($err); ?></p> <!-- print why its not accepted above registration button-->
    <?php endforeach; ?>
    
    <button class="btn" type="submit">Register</button>
  </form>
  
  <p>Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
