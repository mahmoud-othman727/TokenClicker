<?php $user = current_user(); // grab current user information (or if logged out) ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($title); ?> - Token Counter</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
  <a class="brand" href="index.php">Token Counter</a>
  <nav aria-label="Main">
    <?php if ($user): ?> <!-- if user is logged in -->
      <a href="game.php">Play</a>
      <?php if ($user['role'] === 'admin'): ?> 
        <a href="admin.php">Admin</a> 
      <?php endif; ?> <!-- if user is an admin, show Admin in nav bar -->
      <a href="logout.php">Log out (<?php echo e($user['username']); ?>)</a>
    <?php else: ?> <!-- elif not logged in -->
      <a href="login.php">Log in</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container"> <!-- main contents here for each page -->
