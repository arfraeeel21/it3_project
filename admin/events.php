
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

// Add event
if (isset($_POST['add'])) {
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];

    $stmt = $pdo->prepare("INSERT INTO events (event_name, event_date, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$name, $date]);

    logActivity($pdo, $_SESSION['user_id'], "Added event: $name");

    header("Location: events.php");
    exit;
}

// Update event
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];

    $stmt = $pdo->prepare("UPDATE events SET event_name = ?, event_date = ? WHERE id = ?");
    $stmt->execute([$name, $date, $id]);

    logActivity($pdo, $_SESSION['user_id'], "Updated event: $name");

    header("Location: events.php");
    exit;
}

// Delete event
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("SELECT event_name FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();

    if ($name !== false) {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$id]);

        logActivity($pdo, $_SESSION['user_id'], "Deleted event: $name");
    }

    header("Location: events.php");
    exit;
}

// Edit event data
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get events
$events = $pdo->query("SELECT * FROM events ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Events</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">

    <h2>Event Management</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

    <!-- Add Event -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">Add New Event</div>
        <div class="card-body">
            <form method="POST">
                <input type="text" name="event_name" class="form-control mb-3" placeholder="Event Name" required>
                <input type="date" name="event_date" class="form-control mb-3" required>
                <button type="submit" name="add" class="btn btn-primary">Save Event</button>
            </form>
        </div>
    </div>

    <!-- Edit Event -->
    <?php if ($edit): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning">Edit Event</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit['id'] ?>">
                <input type="text" name="event_name" class="form-control mb-3"
                    value="<?= htmlspecialchars($edit['event_name']) ?>" required>
                <input type="date" name="event_date" class="form-control mb-3"
                    value="<?= htmlspecialchars($edit['event_date']) ?>" required>
                <button type="submit" name="update" class="btn btn-success">Update</button>
                <a href="events.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Event History -->
    <div class="card">
        <div class="card-header bg-dark text-white">Event History</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <tr>
                    <th>ID</th>
                    <th>Event Name</th>
                    <th>Event Date</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>

                <?php foreach ($events as $event): ?>
                <tr>
                    <td><?= $event['id'] ?></td>
                    <td><?= htmlspecialchars($event['event_name']) ?></td>
                    <td><?= htmlspecialchars($event['event_date']) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($event['created_at'])) ?></td>
                    <td>
                        <a href="events.php?edit=<?= $event['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="events.php?delete=<?= $event['id'] ?>" class="btn btn-danger btn-sm"
                        onclick="return confirm('Delete this event?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($events)): ?>
                <tr><td colspan="5" class="text-center">No events found.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

</div>
</body>
</html>
