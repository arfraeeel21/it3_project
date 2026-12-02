<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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