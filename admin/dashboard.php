
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

// Dashboard statistics
$members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();

$collections = $pdo->query("
    SELECT SUM(amount_paid) FROM payments
")->fetchColumn() ?? 0;

$expenses = $pdo->query("
    SELECT SUM(amount) FROM expenses
")->fetchColumn() ?? 0;

$balance = $collections - $expenses;

// User login history
$stmt = $pdo->query("
    SELECT username, last_login, last_logout
    FROM users
    ORDER BY id DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Tropa Ambagan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand fw-bold">Tropa Ambagan Admin</span>
        <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container mt-4">

    <h2>Admin Dashboard</h2>
    <p>Welcome, Administrator!</p>

    <div class="row g-3 mt-3">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6>Total Members</h6>
                    <h2><?= $members ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6>Total Collections</h6>
                    <h2>₱<?= number_format($collections, 2) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h6>Total Expenses</h6>
                    <h2>₱<?= number_format($expenses, 2) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-dark text-white">
                <div class="card-body">
                    <h6>Remaining Balance</h6>
                    <h2>₱<?= number_format($balance, 2) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mt-5">Management</h4>

    <div class="list-group mt-3">
        <a href="members.php" class="list-group-item list-group-item-action">Manage Members</a>
        <a href="contributions.php" class="list-group-item list-group-item-action">Manage Contributions</a>
        <a href="expenses.php" class="list-group-item list-group-item-action">Manage Expenses</a>
        <a href="transactions.php" class="list-group-item list-group-item-action">Transaction History</a>
        <a href="activity_logs.php" class="list-group-item list-group-item-action">Activity Logs</a>
    </div>

    <h4 class="mt-5">User Login History</h4>

    <div class="table-responsive mt-3">
        <table class="table table-bordered table-striped bg-white">
            <thead class="table-primary">
                <tr>
                    <th>Username</th>
                    <th>Last Login</th>
                    <th>Last Logout</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['last_login'] ?? 'No login yet') ?></td>
                    <td><?= htmlspecialchars($user['last_logout'] ?? 'No logout yet') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
