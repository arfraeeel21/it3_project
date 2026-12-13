
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

$error = "";

// Add user
if (isset($_POST['add'])) {
    $username = trim($_POST['username']);
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, role)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$username, $password, $role]);

        $user_id = $pdo->lastInsertId();

        if ($role === 'member') {
            $stmt = $pdo->prepare("
                INSERT INTO members (name, contact, user_id)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$name, $contact ?: null, $user_id]);
        }

        $pdo->commit();

        header("Location: users.php");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Username already exists or an error occurred.";
    }
}

// Delete user
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
    }

    header("Location: users.php");
    exit;
}

// Get users
$users = $pdo->query("
    SELECT id, username, role, created_at
    FROM users ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">

    <h2>Manage Users</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card p-3 mb-4">
        <h5>Add New User</h5>

        <form method="POST">
            <input type="text" name="username"
                class="form-control mb-2" placeholder="Username" required>

            <input type="text" name="name"
                class="form-control mb-2" placeholder="Member Full Name" required>

            <input type="text" name="contact"
                class="form-control mb-2" placeholder="Contact Number">

            <input type="password" name="password"
                class="form-control mb-2" placeholder="Password" required>

            <select name="role" class="form-select mb-2" required>
                <option value="member">Member</option>
                <option value="admin">Admin</option>
            </select>

            <button type="submit" name="add" class="btn btn-primary">
                Add User
            </button>
        </form>
    </div>

    <div class="card p-3">
        <h5>User Accounts</h5>

        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['role']) ?></td>
                    <td><?= htmlspecialchars($user['created_at'] ?? '') ?></td>
                    <td>
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <a href="?delete=<?= $user['id'] ?>"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Delete this user?')">
                                Delete
                            </a>
                        <?php else: ?>
                            Current User
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>
</body>
</html>
