<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

// Add member
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $contact = $_POST['contact'];

    $stmt = $pdo->prepare(
        "INSERT INTO members (name, contact) VALUES (?, ?)"
    );
    $stmt->execute([$name, $contact]);

    header("Location: members.php");
    exit;
}

// Delete member
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
    $stmt->execute([$_GET['delete']]);

    header("Location: members.php");
    exit;
}

// Get members
$members = $pdo->query("SELECT * FROM members ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Members</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Manage Members</h2>
    <p>Register and manage group members.</p>

    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <!-- Add Member -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            Add New Member
        </div>

        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Member Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Contact Number</label>
                    <input type="text" name="contact" class="form-control" required>
                </div>

                <button type="submit" name="add" class="btn btn-primary">
                    Add Member
                </button>
            </form>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            Members List
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?= $member['id'] ?></td>
                        <td><?= htmlspecialchars($member['name']) ?></td>
                        <td><?= htmlspecialchars($member['contact']) ?></td>
                        <td>
                            <a href="edit_member.php?id=<?= $member['id'] ?>"
                            class="btn btn-warning btn-sm">Edit</a>

                            <a href="members.php?delete=<?= $member['id'] ?>"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Delete this member?')">
                            Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>

</div>

</body>
</html>