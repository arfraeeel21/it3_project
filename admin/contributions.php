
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

        $stmt = $pdo->prepare("SELECT name FROM members WHERE id=?");
        $stmt->execute([$member_id]);
        $name = $stmt->fetchColumn();

        logActivity($pdo, $_SESSION['user_id'], "Added contribution of ₱$amount for $name");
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
            UPDATE payments SET member_id=?, amount_paid=? WHERE id=?
        ");
        $stmt->execute([$member_id, $amount, $id]);

        $stmt = $pdo->prepare("SELECT name FROM members WHERE id=?");
        $stmt->execute([$member_id]);
        $name = $stmt->fetchColumn();

        logActivity($pdo, $_SESSION['user_id'], "Updated contribution to ₱$amount for $name");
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
        WHERE payments.id=?
    ");
    $stmt->execute([$id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($payment) {
        $stmt = $pdo->prepare("DELETE FROM payments WHERE id=?");
        $stmt->execute([$id]);

        logActivity($pdo, $_SESSION['user_id'],
            "Deleted contribution of ₱{$payment['amount_paid']} for {$payment['name']}");
    }

    header("Location: contributions.php");
    exit;
}

// Get members
$members = $pdo->query("SELECT * FROM members ORDER BY name ASC")
    ->fetchAll(PDO::FETCH_ASSOC);

// Edit contribution
$editPayment = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id=?");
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

$total = $pdo->query("
    SELECT COALESCE(SUM(amount_paid),0) FROM payments
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contributions - Tropa Ambagan</title>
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
.sidebar a:hover, .sidebar a.active { background:#1976d2; color:white; }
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
    <a href="contributions.php" class="active">Contributions</a>
    <a href="expenses.php">Expenses</a>
    <a href="events.php">Events</a>
    <a href="transactions.php">Transactions</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Contribution Management</h2>
    <p class="text-muted">Record and manage member contributions.</p>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Contributions</h6>
        <h2 class="text-success">₱<?= number_format($total,2) ?></h2>
    </div>

    <?php if ($editPayment): ?>
    <div class="card p-4 mb-4">
        <h5>Edit Contribution</h5>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $editPayment['id'] ?>">

            <label class="mb-2">Select Member</label>
            <select name="member_id" class="form-select mb-3" required>
                <?php foreach ($members as $member): ?>
                    <option value="<?= $member['id'] ?>"
                        <?= $member['id'] == $editPayment['member_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($member['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mb-2">Amount (₱)</label>
            <input type="number" name="amount" class="form-control mb-3"
                min="0.01" step="0.01"
                value="<?= htmlspecialchars($editPayment['amount_paid']) ?>" required>

            <button name="update" class="btn btn-primary">Update Contribution</button>
            <a href="contributions.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    <?php else: ?>
    <div class="card p-4 mb-4">
        <h5>Record Contribution</h5>

        <form method="POST">
            <label class="mb-2">Select Member</label>
            <select name="member_id" class="form-select mb-3" required>
                <option value="">Choose Member</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= $member['id'] ?>">
                        <?= htmlspecialchars($member['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mb-2">Amount (₱)</label>
            <input type="number" name="amount" class="form-control mb-3"
                min="0.01" step="0.01" placeholder="Enter amount" required>

            <button name="add" class="btn btn-success">Save Contribution</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card p-4">
        <h5 class="mb-3">Contribution History</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= $payment['id'] ?></td>
                        <td><?= htmlspecialchars($payment['name']) ?></td>
                        <td class="text-success fw-bold">
                            ₱<?= number_format($payment['amount_paid'],2) ?>
                        </td>
                        <td><?= date('M d, Y h:i A', strtotime($payment['payment_date'])) ?></td>
                        <td>
                            <a href="contributions.php?edit=<?= $payment['id'] ?>"
                                class="btn btn-warning btn-sm">Edit</a>

                            <a href="contributions.php?delete=<?= $payment['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this contribution?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="5" class="text-center">No contributions recorded.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
