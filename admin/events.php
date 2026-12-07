
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

// Add event
if (isset($_POST['add'])) {
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];

    if ($name !== '' && $date !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO events (event_name, event_date, created_at)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$name, $date]);

        logActivity($pdo, $_SESSION['user_id'], "Added event: $name");
    }

    header("Location: events.php");
    exit;
}

// Update event
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];

    if ($name !== '' && $date !== '') {
        $stmt = $pdo->prepare("
            UPDATE events SET event_name=?, event_date=? WHERE id=?
        ");
        $stmt->execute([$name, $date, $id]);

        logActivity($pdo, $_SESSION['user_id'], "Updated event: $name");
    }

    header("Location: events.php");
    exit;
}

// Delete event
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("SELECT event_name FROM events WHERE id=?");
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();

    if ($name !== false) {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id=?");
        $stmt->execute([$id]);

        logActivity($pdo, $_SESSION['user_id'], "Deleted event: $name");
    }

    header("Location: events.php");
    exit;
}

// Edit event
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get events
$events = $pdo->query("
    SELECT * FROM events ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalEvents = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Events - Tropa Ambagan</title>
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
.sidebar a:hover, .sidebar a.active {
    background:#1976d2; color:white;
}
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
    <a href="members.php">Members</a>
    <a href="contributions.php">Contributions</a>
    <a href="expenses.php">Expenses</a>
    <a href="events.php" class="active">Events</a>
    <a href="transactions.php">Transactions</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Event Management</h2>
    <p class="text-muted">Create and manage group events.</p>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Events</h6>
        <h2 class="text-primary"><?= $totalEvents ?></h2>
    </div>

    <?php if ($edit): ?>
    <div class="card p-4 mb-4">
        <h5>Edit Event</h5>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $edit['id'] ?>">

            <label class="mb-2">Event Name</label>
            <input type="text" name="event_name" class="form-control mb-3"
                value="<?= htmlspecialchars($edit['event_name']) ?>" required>

            <label class="mb-2">Event Date</label>
            <input type="date" name="event_date" class="form-control mb-3"
                value="<?= htmlspecialchars($edit['event_date']) ?>" required>

            <button name="update" class="btn btn-primary">Update Event</button>
            <a href="events.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    <?php else: ?>
    <div class="card p-4 mb-4">
        <h5>Add New Event</h5>

        <form method="POST">
            <label class="mb-2">Event Name</label>
            <input type="text" name="event_name" class="form-control mb-3"
                placeholder="Enter event name" required>

            <label class="mb-2">Event Date</label>
            <input type="date" name="event_date" class="form-control mb-3" required>

            <button name="add" class="btn btn-primary">Save Event</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card p-4">
        <h5 class="mb-3">Event History</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Event Name</th>
                        <th>Event Date</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= $event['id'] ?></td>
                        <td><?= htmlspecialchars($event['event_name']) ?></td>
                        <td><?= htmlspecialchars($event['event_date']) ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($event['created_at'])) ?></td>
                        <td>
                            <a href="events.php?edit=<?= $event['id'] ?>"
                                class="btn btn-warning btn-sm">Edit</a>

                            <a href="events.php?delete=<?= $event['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this event?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="5" class="text-center">No events found.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
