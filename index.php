<?php
require_once __DIR__ . '/includes/auth.php';
$title = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <img src="assets/img/cookie.svg" alt="A chocolate chip cookie" width="160" height="160">
  <h1>Bake. Upgrade. Rebirth.</h1>
  <p>Click the cookie, buy upgrades that bake for you, then start over stronger with a rebirth bonus.</p>
  <?php if (current_user()): ?>
    <a class="btn" href="game.php">Continue baking</a>
  <?php else: ?>
    <a class="btn" href="register.php">Create an account</a>
    <a class="btn btn-ghost" href="login.php">Log in</a>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
