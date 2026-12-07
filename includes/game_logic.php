<?php
require_once __DIR__.'/db.php'; // establish connection with db

const REBIRTH_COST = 50000; // tokens needed to rebirth for each run
const REBIRTH_BONUS = 0.5; // +(x0.5) on everything per rebirth
const MAX_OFFLINE = 60*60; // max seconds of auto-baking credited per sync (1hr)
const MAX_CPS_CLICK = 20; // anti-cheat: max accepted clicks per second

function rebirth_multiplier(int $rebirths): float { return 1 + REBIRTH_BONUS * $rebirths; }

function upgrade_cost(array $u): int { // $u is an row from the upgrades table
    return (int)ceil($u['base_cost'] * pow((float)$u['cost_growth'], (int)$u['level']));
} // ceiling of base_cost*(cost_growth^level)

// Every upgrade joined with this player's level (0 if never bought)
function load_upgrades(int $uid): array {
    return db_all(
        'SELECT u.id, u.name, u.description, u.base_cost, u.cost_growth, u.power, c.name AS category, 
                c.effect, COALESCE(uu.level,0) AS level, COALESCE(uu.total_bought,0) AS total_bought
         FROM upgrades AS u
         JOIN categories AS c ON c.id = u.category_id
         LEFT JOIN user_upgrades uu ON uu.upgrade_id = u.id AND uu.user_id = ?
         ORDER BY c.id, u.base_cost',
        [$uid]
    ); // COALESCE returns the first value if not null, otherwise returns the next value (0)
} // loads upgrades for player view 

// compute tokens per click and per second, including the rebirth multiplier
function compute_stats(array $upgrades, int $rebirths): array {
    $click = 1.0;
    $cps = 0.0;
    foreach ($upgrades as $u) { // add the effect of each upgrade based on its type's effect (click or auto)
        if ($u['effect'] === 'click') $click += $u['level'] * $u['power']; 
        else $cps += $u['level'] * $u['power']; 
    }
    $mult = rebirth_multiplier($rebirths);
    return ['click' => $click * $mult, 'cps' => $cps * $mult, 'mult' => $mult]; // return stats with rebirth mult
}

// calculate auto-generated + clicked since last call
function sync_game(int $uid, int $clicks = 0): void {
    db_run('INSERT IGNORE INTO game_state (user_id) VALUES (?)', [$uid]); // if game_state row for this user doesn't exist, insert it

    $g = db_row(
        'SELECT rebirths, UNIX_TIMESTAMP(last_tick) AS last_ts, UNIX_TIMESTAMP() AS now_ts
         FROM game_state WHERE user_id = ? 
         FOR UPDATE', // locks this row till transaction ends (see api.php)
        [$uid]
    );

    $lastTick = (int)$g['last_ts'];
    $currentTick = (int)$g['now_ts'];

    $stats = compute_stats(load_upgrades($uid), $g['rebirths']);

    $elapsed = min($currentTick - $lastTick, MAX_OFFLINE);
    if($elapsed<0) $elapsed=0;
    $clicks = min($clicks, ($elapsed + 1) * MAX_CPS_CLICK);
    if($clicks<0) $clicks=0;

    $gain = (float)($elapsed * $stats['cps'] + $clicks * $stats['click']);

    db_run(
        'UPDATE game_state
         SET tokens = tokens + ?, run_generated = run_generated + ?, total_generated = total_generated + ?,
             last_tick = NOW()
         WHERE user_id = ?',
        [$gain, $gain, $gain, $uid] // update row with the new values 
    );
}

// ?string : returns either null or a string (string for error msg, null for success)
function buy_upgrade(int $uid, int $upgradeId): ?string {
    foreach (load_upgrades($uid) as $u) {
        if ($u['id'] !== $upgradeId) continue; // skip till you find the given upgrade 

        $cost = upgrade_cost($u);
        
        $balance=(float)db_value('SELECT tokens FROM game_state WHERE user_id = ?', [$uid]);
        if ($balance < $cost) return 'Not enough tokens.'; 

        db_run('UPDATE game_state SET tokens = tokens - ? WHERE user_id = ?', [$cost, $uid]); 
        db_run(
            'INSERT INTO user_upgrades (user_id, upgrade_id, level, total_bought) VALUES (?, ?, 1, 1)
             ON DUPLICATE KEY UPDATE level = level + 1, total_bought = total_bought + 1',
            [$uid, $upgradeId]
        ); // 2 different queries here, INSERT for first upgrade, second in case of later upgrades (ON DUPLICATE KEY UPDATE)
        return null;
    }
    return 'Unknown upgrade.'; 
}

// reset the run (tokens + upgrade levels), but total_bought and rebirths are kept.
function do_rebirth(int $uid): ?string {
    $generated=(float)db_value('SELECT run_generated FROM game_state WHERE user_id = ?', [$uid]);
    if ($generated < REBIRTH_COST) return 'Generate '. number_format(REBIRTH_COST) .' tokens in one run to rebirth.';

    db_run('UPDATE game_state SET tokens = 0, run_generated = 0, rebirths = rebirths + 1 WHERE user_id = ?', [$uid]); // reset stats
    db_run('UPDATE user_upgrades SET level = 0 WHERE user_id = ?', [$uid]); // reset all user upgrades to level 0
    return null;
}

// all elements needed to display the game
function build_state(int $uid): array {
    $g = db_row('SELECT tokens, run_generated, total_generated, rebirths FROM game_state WHERE user_id = ?', [$uid]);
    $ups = load_upgrades($uid);
    $stats = compute_stats($ups, (int)$g['rebirths']);

    return [
        'tokens' => (float)$g['tokens'],
        'run_generated' => (float)$g['run_generated'],
        'total_generated' => (float)$g['total_generated'],
        'rebirths' => (int)$g['rebirths'],
        'rebirth_cost' => REBIRTH_COST,
        'rebirth_next' => rebirth_multiplier((int)$g['rebirths'] + 1),
        'click' => $stats['click'],
        'cps' => $stats['cps'],
        'mult' => $stats['mult'],
        'upgrades' => array_map(fn($u) => [ // take each upgrade and turn it into these elements:
            'id' => (int)$u['id'],
            'name' => $u['name'],
            'description' => $u['description'],
            'category' => $u['category'],
            'level' => (int)$u['level'],
            'owned_total' => (int)$u['total_bought'],
            'cost' => upgrade_cost($u),
        ], $ups),
    ];
}
