
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

// Get contributions
$payments = $pdo->query("
    SELECT members.name, payments.amount_paid AS amount,
    payments.payment_date AS date, 'Contribution' AS type
    FROM payments
    JOIN members ON payments.member_id = members.id
")->fetchAll(PDO::FETCH_ASSOC);

// Get expenses
$expenses = $pdo->query("
    SELECT description AS name, amount,
    expense_date AS date, 'Expense' AS type
    FROM expenses
")->fetchAll(PDO::FETCH_ASSOC);

// Combine and sort
$transactions = array_merge($payments, $expenses);

usort($transactions, fn($a, $b) =>
    strtotime($b['date']) - strtotime($a['date'])
);

// Financial totals
$totalIncome = $pdo->query("
    SELECT COALESCE(SUM(amount_paid),0) FROM payments
")->fetchColumn();

$totalExpenses = $pdo->query("
    SELECT COALESCE(SUM(amount),0) FROM expenses
")->fetchColumn();

$balance = $totalIncome - $totalExpenses;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Transactions - Tropa Ambagan</title>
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
    <a href="transactions.php" class="active">Transactions</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Transaction History</h2>
    <p class="text-muted">View all group contributions and expenses.</p>

    <!-- Financial Summary -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card p-4">
                <h6 class="text-muted">Total Contributions</h6>
                <h3 class="text-success">
                    ₱<?= number_format($totalIncome,2) ?>
                </h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-4">
                <h6 class="text-muted">Total Expenses</h6>
                <h3 class="text-danger">
                    ₱<?= number_format($totalExpenses,2) ?>
                </h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-4">
                <h6 class="text-muted">Remaining Balance</h6>
                <h3 class="text-primary">
                    ₱<?= number_format($balance,2) ?>
                </h3>
            </div>
        </div>

    </div>

    <!-- Transaction Table -->
    <div class="card p-4">

        <h5 class="mb-3">All Transactions</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Name / Description</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars($t['name']) ?></td>

                        <td>
                            <span class="badge <?= $t['type'] == 'Contribution' ? 'bg-success' : 'bg-danger' ?>">
                                <?= $t['type'] ?>
                            </span>
                        </td>

                        <td class="<?= $t['type'] == 'Contribution' ? 'text-success' : 'text-danger' ?> fw-bold">
                            ₱<?= number_format($t['amount'],2) ?>
                        </td>

                        <td>
                            <?= date('M d, Y h:i A', strtotime($t['date'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            No transactions yet.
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
