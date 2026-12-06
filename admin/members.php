
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

$id = $_GET['id'] ?? 0;

// Get member
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    die("Member not found.");
}

// Update member
if (isset($_POST['update'])) {
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);

    $stmt = $pdo->prepare("
        UPDATE members
        SET name = ?, contact = ?, updated_at = NOW()
        WHERE id = ?
    ");

    $stmt->execute([$name, $contact, $id]);

    logActivity($pdo, $_SESSION['user_id'], 'Updated member information');

    header("Location: members.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Member</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow">
        <div class="card-header bg-warning">
            <h4>Edit Member</h4>
        </div>

        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Member Name</label>
                    <input type="text" name="name" class="form-control"
                        value="<?= htmlspecialchars($member['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label>Contact Number</label>
                    <input type="text" name="contact" class="form-control"
                        value="<?= htmlspecialchars($member['contact']) ?>" required>
                </div>

                <button type="submit" name="update" class="btn btn-primary">
                    Update Member
                </button>

                <a href="members.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
