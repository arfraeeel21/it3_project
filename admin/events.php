
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

$message = "";

// Add Event
if (isset($_POST['add'])) {
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];
    $ambagan = $_POST['ambagan'];

    if ($name !== '' && $date !== '' && is_numeric($ambagan) && $ambagan >= 0) {

        $stmt = $pdo->prepare("
            INSERT INTO events
            (event_name, event_date, ambagan, created_at)
            VALUES (?, ?, ?, NOW())
        ");

        $stmt->execute([$name, $date, $ambagan]);

        logActivity($pdo, $_SESSION['user_id'], "Added event: $name");
    }

    header("Location: events.php");
    exit;
}

// Update Event
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = trim($_POST['event_name']);
    $date = $_POST['event_date'];
    $ambagan = $_POST['ambagan'];

    if ($name !== '' && $date !== '' && is_numeric($ambagan) && $ambagan >= 0) {

        $stmt = $pdo->prepare("
            UPDATE events
            SET event_name = ?, event_date = ?, ambagan = ?
            WHERE id = ?
        ");

        $stmt->execute([$name, $date, $ambagan, $id]);

        logActivity($pdo, $_SESSION['user_id'], "Updated event: $name");
    }

    header("Location: events.php");
    exit;
}

// Delete Event
if (isset($_POST['delete'])) {
    $id = $_POST['id'];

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

// Edit Event
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get Events
$events = $pdo->query("
    SELECT * FROM events
    ORDER BY event_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalEvents = count($events);
$totalAmbagan = array_sum(array_column($events, 'ambagan'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Events - Tropa Ambagan</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    background: #172b4d;
    padding: 25px 15px;
    color: white;
}

.sidebar h4 {
    text-align: center;
    margin-bottom: 30px;
    font-weight: bold;
}

.sidebar a {
    display: block;
    color: #dce6f5;
    text-decoration: none;
    padding: 13px;
    margin-bottom: 6px;
    border-radius: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #1976d2;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.stat-card {
    border-left: 5px solid #1976d2;
}

@media(max-width:768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <h4><i class="bi bi-people-fill"></i> Tropa Ambagan</h4>

    <a href="dashboard.php">
        <i class="bi bi-grid"></i> Dashboard
    </a>

    <a href="members.php">
        <i class="bi bi-people"></i> Members
    </a>

    <a href="contributions.php">
        <i class="bi bi-cash-stack"></i> Contributions
    </a>

    <a href="expenses.php">
        <i class="bi bi-wallet"></i> Expenses
    </a>

    <a href="events.php" class="active">
        <i class="bi bi-calendar-event"></i> Events
    </a>

    <a href="transactions.php">
        <i class="bi bi-arrow-left-right"></i> Transactions
    </a>

    <a href="activity_logs.php">
        <i class="bi bi-clock-history"></i> Activity Logs
    </a>

    <a href="../logout.php" class="mt-4">
        <i class="bi bi-box-arrow-left"></i> Logout
    </a>

</div>

<!-- Main Content -->
<div class="main">

    <h2 class="fw-bold">Event Management</h2>
    <p class="text-muted">Create and manage group events and ambagan.</p>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card stat-card p-4">
                <p class="text-muted mb-1">Total Events</p>
                <h2 class="text-primary"><?= $totalEvents ?></h2>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card stat-card p-4">
                <p class="text-muted mb-1">Total Required Ambagan</p>
                <h2 class="text-success">
                    ₱<?= number_format($totalAmbagan, 2) ?>
                </h2>
            </div>
        </div>

    </div>

    <!-- Add/Edit Form -->
    <div class="card p-4 mb-4">

        <?php if ($edit): ?>

            <h5 class="fw-bold mb-3">
                <i class="bi bi-pencil-square"></i> Edit Event
            </h5>

        <?php else: ?>

            <h5 class="fw-bold mb-3">
                <i class="bi bi-plus-circle"></i> Create New Event
            </h5>

        <?php endif; ?>

        <form method="POST">

            <?php if ($edit): ?>
                <input type="hidden" name="id"
                    value="<?= $edit['id'] ?>">
            <?php endif; ?>

            <label class="mb-2">Event Name</label>

            <input type="text"
                name="event_name"
                class="form-control mb-3"
                placeholder="Enter event name"
                value="<?= htmlspecialchars($edit['event_name'] ?? '') ?>"
                required>

            <label class="mb-2">Event Date</label>

            <input type="date"
                name="event_date"
                class="form-control mb-3"
                value="<?= htmlspecialchars($edit['event_date'] ?? '') ?>"
                required>

            <label class="mb-2">Required Ambagan (₱)</label>

            <input type="number"
                name="ambagan"
                class="form-control mb-3"
                min="0"
                step="0.01"
                placeholder="Enter contribution amount"
                value="<?= htmlspecialchars($edit['ambagan'] ?? '0.00') ?>"
                required>

            <?php if ($edit): ?>

                <button type="submit" name="update"
                    class="btn btn-primary">
                    <i class="bi bi-save"></i> Update Event
                </button>

                <a href="events.php" class="btn btn-secondary">
                    Cancel
                </a>

            <?php else: ?>

                <button type="submit" name="add"
                    class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Save Event
                </button>

            <?php endif; ?>

        </form>

    </div>

    <!-- Event History -->
    <div class="card p-4">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-calendar-check"></i> Event History
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Event Name</th>
                        <th>Event Date</th>
                        <th>Ambagan</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($events as $event): ?>

                    <tr>
                        <td><?= $event['id'] ?></td>

                        <td class="fw-semibold">
                            <?= htmlspecialchars($event['event_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['event_date']) ?>
                        </td>

                        <td class="fw-bold text-success">
                            ₱<?= number_format($event['ambagan'], 2) ?>
                        </td>

                        <td>
                            <?= date('M d, Y h:i A',
                                strtotime($event['created_at'])) ?>
                        </td>

                        <td>
                            <a href="events.php?edit=<?= $event['id'] ?>"
                                class="btn btn-warning btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>

                            <form method="POST" class="d-inline"
                                onsubmit="return confirm('Delete this event?')">

                                <input type="hidden" name="id"
                                    value="<?= $event['id'] ?>">

                                <button type="submit" name="delete"
                                    class="btn btn-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No events found.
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
