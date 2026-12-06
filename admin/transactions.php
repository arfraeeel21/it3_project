
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

$payments = $pdo->query("
    SELECT members.name, payments.amount_paid AS amount,
    payments.payment_date AS date, 'Contribution' AS type
    FROM payments
    JOIN members ON payments.member_id = members.id
")->fetchAll(PDO::FETCH_ASSOC);

$expenses = $pdo->query("
    SELECT description AS name, amount,
    expense_date AS date, 'Expense' AS type
    FROM expenses
")->fetchAll(PDO::FETCH_ASSOC);

// Combine transactions
$transactions = array_merge($payments, $expenses);

// Sort newest first
usort($transactions, function ($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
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

    <div class="card">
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
                        <td><?= htmlspecialchars($t['type']) ?></td>
                        <td>₱<?= number_format($t['amount'], 2) ?></td>
                        <td>
                            <?= date('M d, Y h:i:s A', strtotime($t['date'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="4" class="text-center">No transactions yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>

            </table>

        </div>
    </div>

</div>
</body>
</html>
