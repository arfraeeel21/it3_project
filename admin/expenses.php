
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

// Add expense
if (isset($_POST['add'])) {
    $description = trim($_POST['description']);
    $amount = $_POST['amount'];

    if ($description !== '' && is_numeric($amount) && $amount > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO expenses (description, amount, expense_date)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$description, $amount]);

        logActivity($pdo, $_SESSION['user_id'],
            "Added expense: $description - ₱$amount");
    }

    header("Location: expenses.php");
    exit;
}

// Update expense
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $description = trim($_POST['description']);
    $amount = $_POST['amount'];

    if ($description !== '' && is_numeric($amount) && $amount > 0) {
        $stmt = $pdo->prepare("
            UPDATE expenses SET description=?, amount=? WHERE id=?
        ");
        $stmt->execute([$description, $amount, $id]);

        logActivity($pdo, $_SESSION['user_id'],
            "Updated expense: $description - ₱$amount");
    }

    header("Location: expenses.php");
    exit;
}

// Delete expense
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("
        SELECT description, amount FROM expenses WHERE id=?
    ");
    $stmt->execute([$id]);
    $expense = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($expense) {
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id=?");
        $stmt->execute([$id]);

        logActivity($pdo, $_SESSION['user_id'],
            "Deleted expense: {$expense['description']} - ₱{$expense['amount']}");
    }

    header("Location: expenses.php");
    exit;
}

// Edit expense
$editExpense = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editExpense = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get expenses
$expenses = $pdo->query("
    SELECT * FROM expenses ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Total expenses
$total = $pdo->query("
    SELECT COALESCE(SUM(amount),0) FROM expenses
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Expenses - Tropa Ambagan</title>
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
    <a href="expenses.php" class="active">Expenses</a>
    <a href="events.php">Events</a>
    <a href="transactions.php">Transactions</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="../logout.php" class="mt-4">Logout</a>
</div>

<div class="main">

    <h2>Expense Management</h2>
    <p class="text-muted">Manage Tropa Ambagan group expenses.</p>

    <div class="card p-4 mb-4">
        <h6 class="text-muted">Total Expenses</h6>
        <h2 class="text-danger">₱<?= number_format($total,2) ?></h2>
    </div>

    <?php if ($editExpense): ?>
    <div class="card p-4 mb-4">
        <h5>Edit Expense</h5>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $editExpense['id'] ?>">

            <label class="mb-2">Description</label>
            <input type="text" name="description" class="form-control mb-3"
                value="<?= htmlspecialchars($editExpense['description']) ?>" required>

            <label class="mb-2">Amount (₱)</label>
            <input type="number" name="amount" class="form-control mb-3"
                min="0.01" step="0.01"
                value="<?= htmlspecialchars($editExpense['amount']) ?>" required>

            <button name="update" class="btn btn-primary">Update Expense</button>
            <a href="expenses.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    <?php else: ?>
    <div class="card p-4 mb-4">
        <h5>Add New Expense</h5>

        <form method="POST">
            <label class="mb-2">Description</label>
            <input type="text" name="description" class="form-control mb-3"
                placeholder="Enter expense description" required>

            <label class="mb-2">Amount (₱)</label>
            <input type="number" name="amount" class="form-control mb-3"
                min="0.01" step="0.01" placeholder="Enter amount" required>

            <button name="add" class="btn btn-danger">Save Expense</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card p-4">
        <h5 class="mb-3">Expense History</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Date & Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($expenses as $expense): ?>
                    <tr>
                        <td><?= $expense['id'] ?></td>
                        <td><?= htmlspecialchars($expense['description']) ?></td>
                        <td class="text-danger fw-bold">
                            ₱<?= number_format($expense['amount'],2) ?>
                        </td>
                        <td><?= date('M d, Y h:i A', strtotime($expense['expense_date'])) ?></td>
                        <td>
                            <a href="expenses.php?edit=<?= $expense['id'] ?>"
                                class="btn btn-warning btn-sm">Edit</a>

                            <a href="expenses.php?delete=<?= $expense['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this expense?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="5" class="text-center">No expenses recorded.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
