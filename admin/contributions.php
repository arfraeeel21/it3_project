
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';


adminOnly();

// Add contribution
if (isset($_POST['add'])) {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];

    $stmt = $pdo->prepare("
        INSERT INTO payments (member_id, amount_paid, payment_date)
        VALUES (?, ?, NOW())
    ");

    $stmt->execute([$member_id, $amount]);

    // Get member name
    $stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member_name = $stmt->fetchColumn();

    logActivity(
        $pdo,
        $_SESSION['user_id'],
        "Added contribution of ₱$amount for $member_name"
    );

    header("Location: contributions.php");
    exit;
}


// Get members
$members = $pdo->query("
    SELECT * FROM members ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get contributions
$payments = $pdo->query("
    SELECT payments.*, members.name
    FROM payments
    JOIN members ON payments.member_id = members.id
    ORDER BY payments.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Contributions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Contribution Management</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            Record Contribution
        </div>

        <div class="card-body">
            <form method="POST">

                <div class="mb-3">
                    <label>Select Member</label>
                    <select name="member_id" class="form-select" required>
                        <option value="">Choose Member</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= $member['id'] ?>">
                                <?= htmlspecialchars($member['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Amount (₱)</label>
                    <input type="number" name="amount"
                        class="form-control"
                        min="0.01" step="0.01" required>
                </div>

                <button type="submit" name="add" class="btn btn-success">
                    Save Contribution
                </button>

            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-dark text-white">
            Contribution History
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Payment Date & Time</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= $payment['id'] ?></td>
                        <td><?= htmlspecialchars($payment['name']) ?></td>
                        <td>₱<?= number_format($payment['amount_paid'], 2) ?></td>
                        <td>
                            <?= date('M d, Y h:i:s A', strtotime($payment['payment_date'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            No contributions recorded.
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
