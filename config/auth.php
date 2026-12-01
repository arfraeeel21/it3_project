<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
}

// Admin access only
function adminOnly() {
    checkLogin();

    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../dashboard.php");
        exit;
    }
}

// Member access
function memberOnly() {
    checkLogin();

    if ($_SESSION['role'] !== 'member') {
        header("Location: ../admin/dashboard.php");
        exit;
    }
}
?>