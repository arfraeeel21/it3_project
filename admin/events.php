
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

// Add event
if (isset($_POST['add'])) {
    $event_name = trim($_POST['event_name']);
    $event_date = $_POST['event_date'];

    $stmt = $pdo->prepare("
        INSERT INTO events (event_name, event_date, created_at)
        VALUES (?, ?, NOW())
    ");

    $stmt->execute([$event_name, $event_date]);

    header("Location: events.php");
    exit;
}

// Get events
$events = $pdo->query("
    SELECT * FROM events ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);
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

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">Add New Event</div>
        <div class="card-body">

            <form method="POST">
                <input type="text" name="event_name"
                    class="form-control mb-3"
                    placeholder="Event Name" required>

                <input type="date" name="event_date"
                    class="form-control mb-3" required>

                <button type="submit" name="add" class="btn btn-primary">
                    Save Event
                </button>
            </form>

        </div>
    </div>

    <div class="card">
        <div class="card-header bg-dark text-white">Event History</div>
        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">
                <tr>
                    <th>ID</th>
                    <th>Event Name</th>
                    <th>Event Date</th>
                    <th>Created At</th>
                </tr>

                <?php foreach ($events as $event): ?>
                <tr>
                    <td><?= $event['id'] ?></td>
                    <td><?= htmlspecialchars($event['event_name']) ?></td>
                    <td><?= htmlspecialchars($event['event_date']) ?></td>
                    <td><?= date('M d, Y h:i:s A', strtotime($event['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>

            </table>

        </div>
    </div>

</div>
</body>
</html>
