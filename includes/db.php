<?php
// MySQLi connection + small helpers. Edit the constants to match your MySQL setup.
const DB_HOST = '127.0.0.1';   // use 127.0.0.1 (TCP) rather than 'localhost' (socket) to avoid socket-path problems
const DB_PORT = 3306;          // MAMP often uses 8889
const DB_NAME = 'cookie_clicker';
const DB_USER = 'clicker';
const DB_PASS = 'Clicker#12345';

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // throw exceptions on errors
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $ex) {
            http_response_code(500);
            exit('Database connection failed: ' . htmlspecialchars($ex->getMessage())
                . '. Check the settings in includes/db.php and that sql/schema.sql was imported.');
        }
    }
    return $conn;
}

// Run a prepared statement. Types are picked from the PHP values (int, float, string).
function db_run(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// All rows as an array of associative arrays
function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// First row, or null
function db_row(string $sql, array $params = []): ?array
{
    return db_run($sql, $params)->get_result()->fetch_assoc() ?: null;
}

// First column of the first row, or null
function db_value(string $sql, array $params = [])
{
    $row = db_row($sql, $params);
    return $row ? reset($row) : null;
}

// INSERT / UPDATE / DELETE; returns affected rows
function db_exec(string $sql, array $params = []): int
{
    return db_run($sql, $params)->affected_rows;
}
