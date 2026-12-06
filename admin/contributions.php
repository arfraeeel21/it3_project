
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

// Add contribution
if (isset($_POST['add'])) {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];

    if (is_numeric($amount) && $amount > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO payments (member_id, amount_paid, payment_date)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$member_id, $amount]);

        $stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
        $stmt->execute([$member_id]);
        $member_name = $stmt->fetchColumn();

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Added contribution of ₱$amount for $member_name"
        );
    }

    header("Location: contributions.php");
    exit;
}

// Update contribution
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];

    if (is_numeric($amount) && $amount > 0) {
        $stmt = $pdo->prepare("
            UPDATE payments
            SET member_id = ?, amount_paid = ?
            WHERE id = ?
        ");
        $stmt->execute([$member_id, $amount, $id]);

        $stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
        $stmt->execute([$member_id]);
        $member_name = $stmt->fetchColumn();

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Updated contribution to ₱$amount for $member_name"
        );
    }

    header("Location: contributions.php");
    exit;
}

// Delete contribution
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("
        SELECT payments.amount_paid, members.name
        FROM payments
        JOIN members ON payments.member_id = members.id
        WHERE payments.id = ?
    ");
    $stmt->execute([$id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($payment) {
        $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
        $stmt->execute([$id]);

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Deleted contribution of ₱{$payment['amount_paid']} for {$payment['name']}"
        );
    }

    header("Location: contributions.php");
    exit;
}

// Get members
$members = $pdo->query("
    SELECT * FROM members ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get contribution for editing
$editPayment = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editPayment = $stmt->fetch(PDO::FETCH_ASSOC);
}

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Contributions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Contribution Management</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <!-- Add Contribution -->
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

    <!-- Edit Contribution -->
    <?php if ($editPayment): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning">
            Edit Contribution
        </div>

        <div class="card-body">
            <form method="POST">

                <input type="hidden" name="id"
                    value="<?= $editPayment['id'] ?>">

                <div class="mb-3">
                    <label>Select Member</label>
                    <select name="member_id" class="form-select" required>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= $member['id'] ?>"
                                <?= $member['id'] == $editPayment['member_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($member['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Amount (₱)</label>
                    <input type="number" name="amount"
                        class="form-control"
                        min="0.01" step="0.01"
                        value="<?= htmlspecialchars($editPayment['amount_paid']) ?>"
                        required>
                </div>

                <button type="submit" name="update" class="btn btn-primary">
                    Update Contribution
                </button>

                <a href="contributions.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Contribution History -->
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
                        <th>Action</th>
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
                        <td>
                            <a href="contributions.php?edit=<?= $payment['id'] ?>"
                                class="btn btn-warning btn-sm">
                                Edit
                            </a>

                            <a href="contributions.php?delete=<?= $payment['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to delete this contribution?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="5" class="text-center">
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
