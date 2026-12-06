<?php
// All game rules live here. The server is the source of truth.
require_once __DIR__ . '/db.php';

const REBIRTH_COST  = 100000; // cookies baked in one run needed to rebirth
const REBIRTH_BONUS = 0.5;    // +50% to everything per rebirth
const MAX_OFFLINE   = 28800;  // seconds of auto-baking credited per sync (8h)
const MAX_CPS_CLICK = 20;     // anti-cheat: max accepted clicks per second

function rebirth_multiplier(int $rebirths): float
{
    return 1 + REBIRTH_BONUS * $rebirths;
}

function upgrade_cost(array $u): int
{
    return (int)ceil($u['base_cost'] * pow((float)$u['cost_growth'], (int)$u['level']));
}

// Every upgrade joined with this player's level (0 if never bought)
function load_upgrades(int $uid): array
{
    return db_all(
        'SELECT u.id, u.name, u.description, u.base_cost, u.cost_growth, u.power,
                c.name AS category, c.effect,
                COALESCE(uu.level, 0) AS level,
                COALESCE(uu.total_bought, 0) AS total_bought
         FROM upgrades u
         JOIN categories c ON c.id = u.category_id
         LEFT JOIN user_upgrades uu ON uu.upgrade_id = u.id AND uu.user_id = ?
         ORDER BY c.id, u.base_cost',
        [$uid]
    );
}

// Cookies per click and per second, including the rebirth multiplier
function compute_stats(array $upgrades, int $rebirths): array
{
    $click = 1.0;
    $cps = 0.0;
    foreach ($upgrades as $u) {
        if ($u['effect'] === 'click') {
            $click += $u['level'] * $u['power'];
        } else {
            $cps += $u['level'] * $u['power'];
        }
    }
    $mult = rebirth_multiplier($rebirths);
    return ['click' => $click * $mult, 'cps' => $cps * $mult, 'mult' => $mult];
}

// Credit auto-baking + clicks since last call. Call inside a transaction.
function sync_game(int $uid, int $clicks = 0): void
{
    db_exec('INSERT IGNORE INTO game_state (user_id) VALUES (?)', [$uid]);

    $g = db_row(
        'SELECT rebirths, UNIX_TIMESTAMP(last_tick) AS last_ts, UNIX_TIMESTAMP() AS now_ts
         FROM game_state WHERE user_id = ? FOR UPDATE',
        [$uid]
    );

    $stats   = compute_stats(load_upgrades($uid), (int)$g['rebirths']);
    $elapsed = min(max(0, (int)$g['now_ts'] - (int)$g['last_ts']), MAX_OFFLINE);
    $clicks  = max(0, min($clicks, $elapsed * MAX_CPS_CLICK + MAX_CPS_CLICK));
    $gain    = (float)($elapsed * $stats['cps'] + $clicks * $stats['click']);

    db_exec(
        'UPDATE game_state
         SET cookies = cookies + ?, run_baked = run_baked + ?, total_baked = total_baked + ?,
             last_tick = NOW()
         WHERE user_id = ?',
        [$gain, $gain, $gain, $uid]
    );
}

// Returns an error message, or null on success
function buy_upgrade(int $uid, int $upgradeId): ?string
{
    foreach (load_upgrades($uid) as $u) {
        if ((int)$u['id'] !== $upgradeId) {
            continue;
        }
        $cost = upgrade_cost($u);
        if ((float)db_value('SELECT cookies FROM game_state WHERE user_id = ?', [$uid]) < $cost) {
            return 'Not enough cookies.';
        }
        db_exec('UPDATE game_state SET cookies = cookies - ? WHERE user_id = ?', [$cost, $uid]);
        db_exec(
            'INSERT INTO user_upgrades (user_id, upgrade_id, level, total_bought) VALUES (?, ?, 1, 1)
             ON DUPLICATE KEY UPDATE level = level + 1, total_bought = total_bought + 1',
            [$uid, $upgradeId]
        );
        return null;
    }
    return 'Unknown upgrade.';
}

// Reset the run (cookies + upgrade levels). total_bought and rebirths are kept.
function do_rebirth(int $uid): ?string
{
    if ((float)db_value('SELECT run_baked FROM game_state WHERE user_id = ?', [$uid]) < REBIRTH_COST) {
        return 'Bake ' . number_format(REBIRTH_COST) . ' cookies in one run to rebirth.';
    }
    db_exec('UPDATE game_state SET cookies = 0, run_baked = 0, rebirths = rebirths + 1 WHERE user_id = ?', [$uid]);
    db_exec('UPDATE user_upgrades SET level = 0 WHERE user_id = ?', [$uid]);
    return null;
}

// Everything the browser needs to draw the game
function build_state(int $uid): array
{
    $g = db_row('SELECT cookies, run_baked, total_baked, rebirths FROM game_state WHERE user_id = ?', [$uid]);
    $ups = load_upgrades($uid);
    $stats = compute_stats($ups, (int)$g['rebirths']);

    return [
        'cookies'      => (float)$g['cookies'],
        'run_baked'    => (float)$g['run_baked'],
        'total_baked'  => (float)$g['total_baked'],
        'rebirths'     => (int)$g['rebirths'],
        'rebirth_cost' => REBIRTH_COST,
        'rebirth_next' => rebirth_multiplier((int)$g['rebirths'] + 1),
        'click'        => $stats['click'],
        'cps'          => $stats['cps'],
        'mult'         => $stats['mult'],
        'upgrades'     => array_map(fn($u) => [
            'id'          => (int)$u['id'],
            'name'        => $u['name'],
            'description' => $u['description'],
            'category'    => $u['category'],
            'level'       => (int)$u['level'],
            'owned_total' => (int)$u['total_bought'],
            'cost'        => upgrade_cost($u),
        ], $ups),
    ];
}
