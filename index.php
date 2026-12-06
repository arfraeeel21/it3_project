
<?php
require_once 'config/database.php';
require_once 'config/auth.php';

memberOnly();

$stmt = $pdo->prepare("
    SELECT id FROM members WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("Member profile not found.");
}

$stmt = $pdo->prepare("
    SELECT * FROM payments
    WHERE member_id = ?
    ORDER BY payment_date DESC
");
$stmt->execute([$member['id']]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Welcome, <?= htmlspecialchars($_SESSION['user']) ?>!</h2>

<h3>My Payment History</h3>

<table border="1" cellpadding="10">
    <tr>
        <th>Amount Paid</th>
        <th>Payment Date</th>
    </tr>

    <?php foreach ($payments as $payment): ?>
    <tr>
        <td>₱<?= number_format($payment['amount_paid'], 2) ?></td>
        <td><?= htmlspecialchars($payment['payment_date']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<br>
<a href="logout.php">Logout</a>
