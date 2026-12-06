<?php
require_once 'config/database.php';
require_once 'config/auth.php';

memberOnly();

$id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT * FROM payments WHERE member_id = ?
");
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

$total = 0;
foreach ($payments as $p) {
    $total += $p['amount_paid'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Member Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">

    <h2>Member Dashboard</h2>
    <p>Welcome, <?= htmlspecialchars($_SESSION['user']) ?>!</p>

    <div class="card p-3 mb-3">
        <h5>Total Contributions</h5>
        <h3>₱<?= number_format($total, 2) ?></h3>
    </div>

    <h4>Payment History</h4>

    <table class="table table-bordered">
        <tr>
            <th>Amount</th>
            <th>Payment Date</th>
        </tr>

        <?php foreach ($payments as $p): ?>
        <tr>
            <td>₱<?= number_format($p['amount_paid'], 2) ?></td>
            <td><?= htmlspecialchars($p['payment_date']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <a href="logout.php" class="btn btn-danger">Logout</a>

</div>
</body>
</html>