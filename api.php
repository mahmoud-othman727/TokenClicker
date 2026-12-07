<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/game_logic.php';

header('Content-Type: application/json'); // will return json (since js needs to read it)

if (!current_user()) { 
    exit(json_encode(['error' => 'Please log in.'])); // dont allow logged out users to send requests
} 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    exit(json_encode(['error' => 'POST only.'])); // block anyone trying to access ../api.php
} 

$uid = current_user()['id'];
$action = $_POST['action']; // buy or rebirth
$error = null;

$conn=db();
$conn->begin_transaction();
sync_game($uid, $_POST['clicks']); // add tokens since last sync
if ($action === 'buy') {
    $error = buy_upgrade($uid, ($_POST['upgrade_id']));
} elseif ($action === 'rebirth') {
    $error = do_rebirth($uid);
}
$conn->commit(); 

echo json_encode(build_state($uid) + ['error' => $error]); // returns array with game data (tokens, rates, etc..) + errors