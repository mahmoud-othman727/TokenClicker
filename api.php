<?php
// JSON endpoint used by assets/js/game.js. POST only.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game_logic.php';

header('Content-Type: application/json');

if (!current_user()) {
    http_response_code(401);
    exit(json_encode(['error' => 'Please log in.']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only.']));
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid token. Reload the page.']));
}

$uid    = (int)current_user()['id'];
$action = $_POST['action'] ?? 'sync';
$error  = null;

try {
    db()->begin_transaction();
    sync_game($uid, (int)($_POST['clicks'] ?? 0)); // always credit clicks + idle time first
    if ($action === 'buy') {
        $error = buy_upgrade($uid, (int)($_POST['upgrade_id'] ?? 0));
    } elseif ($action === 'rebirth') {
        $error = do_rebirth($uid);
    }
    db()->commit();
} catch (Throwable $ex) {
    try { db()->rollback(); } catch (Throwable $ignored) {}
    http_response_code(500);
    exit(json_encode(['error' => 'Server error: ' . $ex->getMessage()]));
}

echo json_encode(build_state($uid) + ['error' => $error]);
