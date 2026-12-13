<?php
require_once 'config/database.php';

$error = "";

if (isset($_POST['register'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $name = $_POST['name'];
    $contact = $_POST['contact'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password, role) VALUES (?, ?, 'member')"
        );
        $stmt->execute([$username, $password]);

        $user_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO members (user_id, name, contact, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $name, $contact]);

        $pdo->commit();

        header("Location: login.php");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Username already exists or registration failed.";
    }
}
?>

<h2>Member Registration</h2>

<form method="POST">
    <input name="name" placeholder="Full Name" required><br><br>
    <input name="contact" placeholder="Contact Number" required><br><br>
    <input name="username" placeholder="Username" required><br><br>
    <input type="password" name="password" placeholder="Password" required><br><br>
    <button name="register">Register</button>
</form>

<p style="color:red;"><?= htmlspecialchars($error) ?></p>

<a href="login.php">Already have an account? Login</a>