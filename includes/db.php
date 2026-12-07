<?php
// MySQLi connection 
function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new mysqli('localhost', 'clicker', 'Clicker#12345', 'token_generator');
        } catch (mysqli_sql_exception $ex) {
            exit('Database connection failed: ' . $ex->getMessage()); // print why the connection failed
        }
    }
    return $conn;
}

function db_run(string $sql, array $params = []): mysqli_stmt { // separate input from sql statement to avoid sql injections
    $conn = db(); // establish connection with db
    $stmt = $conn->prepare($sql); // create sql statement object (without changing the '?' slots)
    if ($params) { // if not empty 
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's'); // fill $types with the $param element types
        }
        $stmt->bind_param($types, ...$params); // replace the '?' slots with the input in $params
        // ... to separate the array (eg ['hello', 12] -> 'hello', 12)
    }
    $stmt->execute(); // execute the statement in sql
    return $stmt; // return query result
}

// return all rows as an array of arrays that each hold one row
function db_all(string $sql, array $params = []): array { 
    return db_run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC); 
}

// First row, or null
function db_row(string $sql, array $params = []): ?array {
    return db_run($sql, $params)->get_result()->fetch_assoc() ?: null;
}

// First column of the first row, or null
function db_value(string $sql, array $params = []) {
    $row = db_row($sql, $params);
    return $row ? reset($row) : null;
}

// INSERT / UPDATE / DELETE; returns affected rows
function db_exec(string $sql, array $params = []): int {
    return db_run($sql, $params)->affected_rows;
}
