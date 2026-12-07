<?php
    require_once __DIR__ . '/includes/auth.php';
    $_SESSION = []; // empty session to log user out 
    session_destroy();
    header('Location: index.php');
    exit;
// note: no closing tag on php-only files as standard practice 