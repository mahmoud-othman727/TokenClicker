<?php
  require_once __DIR__.'/includes/auth.php';
  require_login(); // can't access game without logging in

  $title = 'Play'; // for header.php <title>
  require __DIR__.'/includes/header.php';
?>

<div class="game">
  <section class="card generate" aria-labelledby="generate-title">
      <h1 id="generate-title"><span id="tokens">0</span> tokens</h1>
      <p class="muted"><span id="cps">0</span> per second · <span id="click">1</span> per click</p>
      <button id="token" class="token-btn" type="button">
        <img src="assets/img/token.png" alt="generate a token (click)" width="220" height="220">
      </button> <!-- the button is an image (token.png) -->
      <p id="msg" class="alert" hidden></p> <!-- to show error if needed -->
  </section>

  <div class="side">
    <section class="card" aria-labelledby="rebirth-title">
      <h2 id="rebirth-title">Rebirth</h2>
      <p>Rebirths: <strong id="rebirths">0</strong> · bonus: <strong id="mult">x1</strong></p>
      <p class="muted">generate <span id="rebirth-cost"></span> tokens in one run (<span id="run-generated">0</span> so far).
        Resets tokens and upgrade levels. Next bonus: <span id="rebirth-next"></span>.</p>
      <button id="rebirth-btn" class="btn" type="button" disabled>Rebirth</button>
    </section>

    <section class="card" aria-labelledby="up-title">
      <h2 id="up-title">Upgrades</h2>
      <div id="upgrades"></div> <!-- game.js handles showing the upgrades here -->
    </section>
  </div>
</div>

<script src="assets/js/game.js"></script> <!-- run game.js script -->

<?php require __DIR__ . '/includes/footer.php'; ?>
