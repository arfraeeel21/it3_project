
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

$search = trim($_GET['search'] ?? '');
$id = $_GET['id'] ?? null;
$error = "";

// Update member
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);

    if ($name !== '' && $contact !== '') {
        $stmt = $pdo->prepare("
            UPDATE members
            SET name = ?, contact = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $contact, $id]);

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Updated member: $name"
        );

        header("Location: edit_member.php");
        exit;
    }

    $error = "Please complete all fields.";
}

// Get member for editing
$member = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Search members
$stmt = $pdo->prepare("
    SELECT * FROM members
    WHERE name LIKE ?
    ORDER BY name ASC
");
$stmt->execute(["%$search%"]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Member Management</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

    <!-- Search -->
    <form method="GET" class="mb-4">
        <div class="input-group">
            <input type="text" name="search"
                class="form-control"
                placeholder="Search member name..."
                value="<?= htmlspecialchars($search) ?>">

            <button class="btn btn-primary">Search</button>
            <a href="edit_member.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <!-- Edit Form -->
    <?php if ($member): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning">
            <h5>Edit Member</h5>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="id"
                    value="<?= $member['id'] ?>">

                <div class="mb-3">
                    <label>Member Name</label>
                    <input type="text" name="name"
                        class="form-control"
                        value="<?= htmlspecialchars($member['name']) ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label>Contact Number</label>
                    <input type="text" name="contact"
                        class="form-control"
                        value="<?= htmlspecialchars($member['contact']) ?>"
                        required>
                </div>

                <button type="submit" name="update"
                    class="btn btn-primary">Update Member</button>

                <a href="edit_member.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Member List -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            Member List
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
                    <?php foreach ($members as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['contact']) ?></td>
                        <td>
                            <a href="edit_member.php?id=<?= $row['id'] ?>"
                                class="btn btn-warning btn-sm">
                                Edit
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            No members found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
