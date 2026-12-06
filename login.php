<?php
session_start();
require_once 'config/database.php';

$error = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $stmt = $pdo->prepare("
    UPDATE users SET last_login = NOW() WHERE id = ?
");
$stmt->execute([$user['id']]);

        if ($user['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: index.php");
        }

        exit;

    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tropa Ambagan Login</title>
</head>
<body>

<h2>Tropa Ambagan Login</h2>

<form method="POST">

    <input type="text" name="username"
        placeholder="Username" required>
    <br><br>

    <input type="password" name="password"
        placeholder="Password" required>
    <br><br>

    <button type="submit" name="login">Login</button>

</form>

<p style="color:red;">
    <?= htmlspecialchars($error) ?>
</p>

</body>
</html>