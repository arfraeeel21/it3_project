
<?php
require_once 'config/database.php';
require_once 'config/auth.php';

$user = $_SESSION['user'];
$isAdmin = ($user['role'] === 'admin');

$message = "";

// Create event - Admin only
if (isset($_POST['create_event']) && $isAdmin) {

    $event_name = trim($_POST['event_name']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $ambagan = $_POST['ambagan'];

    if ($event_name && $event_date && $ambagan !== '') {

        $stmt = $pdo->prepare("
            INSERT INTO events
            (event_name, description, event_date, ambagan)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $event_name,
            $description,
            $event_date,
            $ambagan
        ]);

        $message = "Event created successfully!";
    }
}

// Get all events
$stmt = $pdo->query("
    SELECT * FROM events
    ORDER BY event_date DESC
");

$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Events</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

    <h2>Events and Ambagan</h2>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>

        <div class="card p-3 mb-4">
            <h4>Create New Event</h4>

            <form method="POST">

                <input type="text" name="event_name"
                    class="form-control mb-2"
                    placeholder="Event Name" required>

                <textarea name="description"
                    class="form-control mb-2"
                    placeholder="Event Description"></textarea>

                <label>Event Date</label>
                <input type="date" name="event_date"
                    class="form-control mb-2" required>

                <label>Ambagan Amount (₱)</label>
                <input type="number" name="ambagan"
                    class="form-control mb-3"
                    min="0" step="0.01" required>

                <button type="submit" name="create_event"
                    class="btn btn-primary">
                    Create Event
                </button>

            </form>
        </div>

    <?php endif; ?>

    <h4>Available Events</h4>

    <div class="row">

        <?php foreach ($events as $event): ?>

            <div class="col-md-4 mb-3">

                <div class="card p-3 h-100">

                    <h5>
                        <?= htmlspecialchars($event['event_name']) ?>
                    </h5>

                    <p>
                        <?= htmlspecialchars($event['description'] ?? '') ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= htmlspecialchars($event['event_date']) ?>
                    </p>

                    <h5 class="text-success">
                        ₱<?= number_format($event['ambagan'], 2) ?>
                    </h5>

                    <small>Required Ambagan</small>

                </div>

            </div>

        <?php endforeach; ?>

        <?php if (empty($events)): ?>
            <p>No events available.</p>
        <?php endif; ?>

    </div>

</div>

</body>
</html>
