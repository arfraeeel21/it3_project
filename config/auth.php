<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', 'http://localhost/it3');

// Load .env
$_envFile = __DIR__ . '/../.env';
if (file_exists($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        if (strpos(trim($_line), '#') === 0) continue;
        if (strpos($_line, '=') === false) continue;
        [$_k, $_v] = explode('=', $_line, 2);
        $_ENV[trim($_k)] = trim($_v);
    }
}
unset($_envFile, $_line, $_k, $_v);

// ---- Google OAuth ----
define('GOOGLE_CLIENT_ID',     $_ENV['GOOGLE_CLIENT_ID']     ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI',  $_ENV['GOOGLE_REDIRECT_URI']  ?? BASE_URL . '/auth/google-callback.php');

// Check login
function checkLogin() {

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }

}

// Admin only
function adminOnly() {

    checkLogin();

    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../index.php");
        exit;
    }

}

// Member only
function memberOnly() {

    checkLogin();

    if ($_SESSION['role'] !== 'member') {
        header("Location: ../admin/dashboard.php");
        exit;
    }

}
?>