<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

$payments = $pdo->query("
    SELECT members.name, payments.amount_paid AS amount,
    payments.payment_date AS date, 'Contribution' AS type
    FROM payments
    JOIN members ON payments.member_id = members.id
")->fetchAll();

$expenses = $pdo->query("
    SELECT description AS name, amount, expense_date AS date,
    'Expense' AS type
    FROM expenses
")->fetchAll();

$transactions = array_merge($payments, $expenses);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Transaction History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">

    <h2>Transaction History</h2>

    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <table class="table table-bordered table-striped">
        <tr>
            <th>Name / Description</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Date</th>
        </tr>

        <?php foreach ($transactions as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['name']) ?></td>
            <td><?= $t['type'] ?></td>
            <td>₱<?= number_format($t['amount'], 2) ?></td>
            <td><?= htmlspecialchars($t['date']) ?></td>
        </tr>
        <?php endforeach; ?>

    </table>

</div>
</body>
</html>