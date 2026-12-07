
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

// Combine transactions
$transactions = array_merge($payments, $expenses);

// Sort newest first
usort($transactions, fn($a, $b) =>
    strtotime($b['date']) - strtotime($a['date'])
);

// Calculate totals
$totalIncome = $pdo->query("
    SELECT COALESCE(SUM(amount_paid), 0) FROM payments
")->fetchColumn();

$totalExpenses = $pdo->query("
    SELECT COALESCE(SUM(amount), 0) FROM expenses
")->fetchColumn();

$balance = $totalIncome - $totalExpenses;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Transaction History</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <!-- Summary -->
    <div class="row mb-4">

        <div class="col-md-4 mb-2">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6>Total Contributions</h6>
                    <h4>₱<?= number_format($totalIncome, 2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-2">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h6>Total Expenses</h6>
                    <h4>₱<?= number_format($totalExpenses, 2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-2">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6>Remaining Balance</h6>
                    <h4>₱<?= number_format($balance, 2) ?></h4>
                </div>
            </div>
        </div>

    </div>

    <!-- Transaction History -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            All Transactions
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">
                <thead class="table-dark">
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

                        <td>₱<?= number_format($t['amount'], 2) ?></td>

                        <td>
                            <?= date('M d, Y h:i:s A', strtotime($t['date'])) ?>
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
