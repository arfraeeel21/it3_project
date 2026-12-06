
<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        UPDATE users SET last_logout = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
}

session_unset();
session_destroy();

header("Location: login.php");
exit;
?>
