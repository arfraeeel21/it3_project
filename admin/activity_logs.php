
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

$logs = $pdo->query("
    SELECT activity_logs.*, users.username
    FROM activity_logs
    JOIN users ON activity_logs.user_id = users.id
    ORDER BY activity_logs.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalLogs = count($logs);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Activity Logs - Tropa Ambagan</title>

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
    <a href="events.php">Events</a>
    <a href="transactions.php">Transactions</a>
    <a href="activity_logs.php" class="active">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Activity Logs</h2>
    <p class="text-muted">Monitor recorded activities in the system.</p>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Recorded Activities</h6>
        <h3 class="text-primary"><?= $totalLogs ?></h3>
    </div>

    <div class="card p-4">
        <h5 class="mb-3">Recent Activities</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Username</th>
                        <th>Action</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['username']) ?></td>
                        <td><?= htmlspecialchars($log['action']) ?></td>
                        <td>
                            <?= date('M d, Y h:i A', strtotime($log['created_at'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="3" class="text-center">
                            No activity recorded.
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
