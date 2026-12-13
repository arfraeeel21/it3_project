
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

$error = "";

// Get members and events
$members = $pdo->query("
    SELECT id, name FROM members ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$events = $pdo->query("
    SELECT id, event_name, ambagan
    FROM events
    ORDER BY event_date DESC
")->fetchAll(PDO::FETCH_ASSOC);


// Add payment
if (isset($_POST['add'])) {
    $member_id = (int) $_POST['member_id'];
    $event_id = (int) $_POST['event_id'];
    $amount = $_POST['amount'];

    if (!is_numeric($amount) || $amount <= 0) {
        $error = "Enter a valid payment amount.";
    } else {
        // Find member's contribution for this event
        $stmt = $pdo->prepare("
            SELECT id, amount
            FROM contributions
            WHERE member_id = ? AND event_id = ?
        ");
        $stmt->execute([$member_id, $event_id]);
        $contribution = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$contribution) {
            $error = "Contribution record not found for this member and event.";
        } else {
            // Check remaining balance
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(amount_paid), 0)
                FROM payments
                WHERE contribution_id = ?
            ");
            $stmt->execute([$contribution['id']]);
            $paid = (float) $stmt->fetchColumn();

            $balance = (float) $contribution['amount'] - $paid;

            if ((float) $amount > $balance) {
                $error = "Payment exceeds the remaining balance of ₱"
                    . number_format(max(0, $balance), 2);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO payments
                    (contribution_id, member_id, amount_paid, payment_date)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $contribution['id'],
                    $member_id,
                    $amount
                ]);

                logActivity(
                    $pdo,
                    $_SESSION['user_id'],
                    "Recorded payment of ₱$amount for member ID $member_id, event ID $event_id"
                );

                header("Location: contributions.php");
                exit;
            }
        }
    }
}


// Update payment
if (isset($_POST['update'])) {
    $id = (int) $_POST['id'];
    $member_id = (int) $_POST['member_id'];
    $event_id = (int) $_POST['event_id'];
    $amount = $_POST['amount'];

    if (!is_numeric($amount) || $amount <= 0) {
        $error = "Enter a valid payment amount.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id, amount
            FROM contributions
            WHERE member_id = ? AND event_id = ?
        ");
        $stmt->execute([$member_id, $event_id]);
        $contribution = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$contribution) {
            $error = "Contribution record not found.";
        } else {
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(amount_paid), 0)
                FROM payments
                WHERE contribution_id = ? AND id != ?
            ");
            $stmt->execute([$contribution['id'], $id]);
            $otherPayments = (float) $stmt->fetchColumn();

            $balance = (float) $contribution['amount'] - $otherPayments;

            if ((float) $amount > $balance) {
                $error = "Payment exceeds the remaining balance of ₱"
                    . number_format(max(0, $balance), 2);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE payments
                    SET contribution_id = ?,
                        member_id = ?,
                        amount_paid = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $contribution['id'],
                    $member_id,
                    $amount,
                    $id
                ]);

                logActivity(
                    $pdo,
                    $_SESSION['user_id'],
                    "Updated payment ID $id to ₱$amount"
                );

                header("Location: contributions.php");
                exit;
            }
        }
    }
}


// Delete payment
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $pdo->prepare("
        SELECT amount_paid FROM payments WHERE id = ?
    ");
    $stmt->execute([$id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($payment) {
        $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
        $stmt->execute([$id]);

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Deleted payment ID $id worth ₱{$payment['amount_paid']}"
        );
    }

    header("Location: contributions.php");
    exit;
}


// Get payment being edited
$editPayment = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.event_id
        FROM payments p
        LEFT JOIN contributions c ON p.contribution_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([(int) $_GET['edit']]);
    $editPayment = $stmt->fetch(PDO::FETCH_ASSOC);
}


// Get payment history
$payments = $pdo->query("
    SELECT
        p.*,
        m.name,
        e.event_name,
        e.ambagan
    FROM payments p
    LEFT JOIN members m ON p.member_id = m.id
    LEFT JOIN contributions c ON p.contribution_id = c.id
    LEFT JOIN events e ON c.event_id = e.id
    ORDER BY p.id DESC
")->fetchAll(PDO::FETCH_ASSOC);


// Total payments
$total = $pdo->query("
    SELECT COALESCE(SUM(amount_paid), 0)
    FROM payments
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
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    background: #172b4d;
    padding: 25px 15px;
    color: white;
}

.sidebar h4 {
    text-align: center;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    color: #dce6f5;
    text-decoration: none;
    padding: 13px;
    margin-bottom: 6px;
    border-radius: 6px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #1976d2;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.card {
    border: 0;
    border-radius: 10px;
    box-shadow: 0 2px 8px #00000010;
}

@media(max-width:768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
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
    <p class="text-muted">Record and manage event payments.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Contributions Collected</h6>
        <h2 class="text-success">
            ₱<?= number_format($total, 2) ?>
        </h2>
    </div>


    <div class="card p-4 mb-4">

        <h5>
            <?= $editPayment ? 'Edit Payment' : 'Record Payment' ?>
        </h5>

        <form method="POST">

            <?php if ($editPayment): ?>
                <input type="hidden" name="id"
                    value="<?= $editPayment['id'] ?>">
            <?php endif; ?>

            <label class="mb-2">Select Member</label>

            <select name="member_id" class="form-select mb-3" required>
                <option value="">Choose Member</option>

                <?php foreach ($members as $member): ?>
                    <option value="<?= $member['id'] ?>"
                        <?= $editPayment &&
                            $editPayment['member_id'] == $member['id']
                            ? 'selected' : '' ?>>

                        <?= htmlspecialchars($member['name']) ?>

                    </option>
                <?php endforeach; ?>
            </select>


            <label class="mb-2">Select Event</label>

            <select name="event_id" class="form-select mb-3" required>
                <option value="">Choose Event</option>

                <?php foreach ($events as $event): ?>
                    <option value="<?= $event['id'] ?>"
                        <?= $editPayment &&
                            $editPayment['event_id'] == $event['id']
                            ? 'selected' : '' ?>>

                        <?= htmlspecialchars($event['event_name']) ?>
                        - Required: ₱<?= number_format($event['ambagan'], 2) ?>

                    </option>
                <?php endforeach; ?>
            </select>


            <label class="mb-2">Amount Paid (₱)</label>

            <input
                type="number"
                name="amount"
                class="form-control mb-3"
                min="0.01"
                step="0.01"
                value="<?= $editPayment
                    ? htmlspecialchars($editPayment['amount_paid'])
                    : '' ?>"
                placeholder="Enter amount paid"
                required
            >

            <?php if ($editPayment): ?>

                <button type="submit" name="update"
                    class="btn btn-primary">
                    Update Payment
                </button>

                <a href="contributions.php"
                    class="btn btn-secondary">
                    Cancel
                </a>

            <?php else: ?>

                <button type="submit" name="add"
                    class="btn btn-success">
                    Save Payment
                </button>

            <?php endif; ?>

        </form>
    </div>


    <div class="card p-4">

        <h5 class="mb-3">Payment History</h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Event</th>
                        <th>Amount Paid</th>
                        <th>Payment Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($payments as $payment): ?>

                    <tr>
                        <td><?= $payment['id'] ?></td>

                        <td>
                            <?= htmlspecialchars($payment['name'] ?? 'Unknown') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['event_name'] ?? 'Unassigned / Old Payment') ?>
                        </td>

                        <td class="text-success fw-bold">
                            ₱<?= number_format($payment['amount_paid'], 2) ?>
                        </td>

                        <td>
                            <?= $payment['payment_date']
                                ? date('M d, Y h:i A',
                                    strtotime($payment['payment_date']))
                                : 'N/A' ?>
                        </td>

                        <td>
                            <a href="contributions.php?edit=<?= $payment['id'] ?>"
                                class="btn btn-warning btn-sm">
                                Edit
                            </a>

                            <a href="contributions.php?delete=<?= $payment['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this payment?')">
                                Delete
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="6" class="text-center">
                            No payments recorded.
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
