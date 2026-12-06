<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$title = 'Play';
$bodyAttrs = 'data-csrf="' . e(csrf_token()) . '"';
require __DIR__ . '/includes/header.php';
?>
<div class="game">
  <section class="card bake" aria-labelledby="bake-title">
    <h1 id="bake-title"><span id="cookies">0</span> cookies</h1>
    <p class="muted"><span id="cps">0</span> per second · <span id="click">1</span> per click</p>
    <button id="cookie" class="cookie-btn" type="button">
      <img src="assets/img/cookie.svg" alt="Bake a cookie (click)" width="220" height="220">
    </button>
    <p id="msg" class="alert" role="alert" hidden></p>
  </section>

  <div class="side">
    <section class="card" aria-labelledby="rebirth-title">
      <h2 id="rebirth-title">Rebirth</h2>
      <p>Rebirths: <strong id="rebirths">0</strong> · bonus: <strong id="mult">x1</strong></p>
      <p class="muted">Bake <span id="rebirth-cost"></span> cookies in one run (<span id="run-baked">0</span> so far).
        Resets cookies and upgrade levels. Next bonus: <span id="rebirth-next"></span>.</p>
      <button id="rebirth-btn" class="btn" type="button" disabled>Rebirth</button>
    </section>

    <section class="card" aria-labelledby="up-title">
      <h2 id="up-title">Upgrades</h2>
      <div id="upgrades"></div>
    </section>
  </div>
</div>
<script src="assets/js/game.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
