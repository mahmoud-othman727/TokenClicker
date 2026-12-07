<?php
  require_once __DIR__.'/includes/auth.php'; // run auth.php (if not already ran) starting from current path __DIR__ 
  $title = 'Home'; // name for the header.php <title>
  require __DIR__.'/includes/header.php'; // add header every time 
?>
<section class="hero">
  <img src="assets/img/token.png" alt="A free token!" width="160" height="160">
  <h1>Generate. Upgrade. Rebirth.</h1>
  <p>Click the token, buy upgrades that generate for you, then start over stronger with a rebirth bonus.</p>
  <?php if (current_user()): ?> <!-- if user is logged in -->
    <a class="btn" href="game.php">Continue generating</a>
  <?php else: ?> <!-- if logged out, offer registration -->
    <a class="btn" href="register.php">Create an account</a>
    <a class="btn btn-ghost" href="login.php">Log in</a>
  <?php endif; ?>
</section>
<?php 
  require __DIR__ . '/includes/footer.php'; // add footer at end 
 ?> 