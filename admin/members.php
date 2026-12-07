
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

$search = trim($_GET['search'] ?? '');
$error = "";

// Add member
if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);

    if ($name && $contact) {
        $stmt = $pdo->prepare("INSERT INTO members (name, contact) VALUES (?, ?)");
        $stmt->execute([$name, $contact]);

        logActivity($pdo, $_SESSION['user_id'], "Added member: $name");
        header("Location: members.php");
        exit;
    }
    $error = "Please complete all fields.";
}

// Update member
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);

    if ($name && $contact) {
        $stmt = $pdo->prepare("
            UPDATE members SET name=?, contact=?, updated_at=NOW()
            WHERE id=?
        ");
        $stmt->execute([$name, $contact, $id]);

        logActivity($pdo, $_SESSION['user_id'], "Updated member: $name");
        header("Location: members.php");
        exit;
    }
    $error = "Please complete all fields.";
}

// Delete member
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("SELECT name FROM members WHERE id=?");
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();

    if ($name) {
        $stmt = $pdo->prepare("DELETE FROM members WHERE id=?");
        $stmt->execute([$id]);
        logActivity($pdo, $_SESSION['user_id'], "Deleted member: $name");
    }

    header("Location: members.php");
    exit;
}

// Edit member
$member = null;
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id=?");
    $stmt->execute([$_GET['id']]);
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

$totalMembers = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Members - Tropa Ambagan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; font-family:Arial,sans-serif; }
.sidebar {
    width:240px; height:100vh; position:fixed;
    background:#172b4d; padding:25px 15px; color:white;
}
.sidebar h4 { text-align:center; margin-bottom:30px; }
.sidebar a {
    display:block; color:#dce6f5; text-decoration:none;
    padding:13px; margin-bottom:6px; border-radius:6px;
}
.sidebar a:hover, .sidebar a.active { background:#1976d2; color:white; }
.main { margin-left:240px; padding:30px; }
.card {
    border:0; border-radius:10px;
    box-shadow:0 2px 8px #00000010;
}
@media(max-width:768px) {
    .sidebar { width:100%; height:auto; position:relative; }
    .main { margin-left:0; padding:15px; }
}
</style>
</head>

<body>

<div class="sidebar">
    <h4>Tropa Ambagan</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="members.php" class="active">Members</a>
    <a href="contributions.php">Contributions</a>
    <a href="expenses.php">Expenses</a>
    <a href="events.php">Events</a>
    <a href="transactions.php">Transactions</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Member Management</h2>
    <p class="text-muted">Manage your group members here.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Members</h6>
        <h2><?= $totalMembers ?></h2>
    </div>

    <?php if ($member): ?>
    <div class="card p-4 mb-4">
        <h5>Edit Member</h5>
        <form method="POST">
            <input type="hidden" name="id" value="<?= $member['id'] ?>">

            <input type="text" name="name" class="form-control mb-3"
                value="<?= htmlspecialchars($member['name']) ?>" required>

            <input type="text" name="contact" class="form-control mb-3"
                value="<?= htmlspecialchars($member['contact']) ?>" required>

            <button name="update" class="btn btn-primary">Update Member</button>
            <a href="members.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    <?php else: ?>
    <div class="card p-4 mb-4">
        <h5>Add New Member</h5>
        <form method="POST">
            <input type="text" name="name" class="form-control mb-3"
                placeholder="Member Name" required>

            <input type="text" name="contact" class="form-control mb-3"
                placeholder="Contact Number" required>

            <button name="add" class="btn btn-primary">Add Member</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card p-4">
        <h5 class="mb-3">Member List</h5>

        <form method="GET" class="input-group mb-3">
            <input type="text" name="search" class="form-control"
                placeholder="Search member..."
                value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary">Search</button>
            <a href="members.php" class="btn btn-secondary">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($members as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['contact']) ?></td>
                        <td>
                            <a href="members.php?id=<?= $row['id'] ?>"
                                class="btn btn-warning btn-sm">Edit</a>

                            <a href="members.php?delete=<?= $row['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this member?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="4" class="text-center">No members found.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
