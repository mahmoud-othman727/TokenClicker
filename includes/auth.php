<?php
// sessions management and access control (for admin dashboard)
session_start(); // read/create cookie for current user

function current_user(): ?array {
    return $_SESSION['user'] ?? null; // return logged in user information if it exists
}

function require_login(): void {
    if (!current_user()) { // if not logged in 
        header('Location: login.php'); // go to login page
        exit;
    }
}

function require_admin(): void {
    require_login(); // if logged in 
    if (current_user()['role'] !== 'admin') { // if user is not admin
        http_response_code(403); // show restricted access error
        exit('Admins only.');
    }
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); // prevents html scripts in inputs from running 
    // eg <script>alert(1)</script> becomes a normal string instead of running as a js script
}
