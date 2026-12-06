<?php
// Usage: set $title (and optionally $bodyAttrs) then require this file.
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Crumb Counter') ?> – Crumb Counter</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body <?= $bodyAttrs ?? '' ?>>
<header class="site-header">
  <a class="brand" href="index.php">Crumb Counter</a>
  <nav aria-label="Main">
    <?php if ($user): ?>
      <a href="game.php">Play</a>
      <?php if ($user['role'] === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
      <a href="logout.php">Log out (<?= e($user['username']) ?>)</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
