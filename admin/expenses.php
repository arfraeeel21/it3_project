
<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/log_activity.php';

adminOnly();

// Add expense
if (isset($_POST['add'])) {
    $description = trim($_POST['description']);
    $amount = $_POST['amount'];

    $stmt = $pdo->prepare("
        INSERT INTO expenses (description, amount, expense_date)
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$description, $amount]);

    logActivity(
        $pdo,
        $_SESSION['user_id'],
        "Added expense: $description - ₱$amount"
    );

    header("Location: expenses.php");
    exit;
}

// Delete expense
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("
        SELECT description, amount FROM expenses WHERE id = ?
    ");
    $stmt->execute([$id]);
    $expense = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($expense) {
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->execute([$id]);

        logActivity(
            $pdo,
            $_SESSION['user_id'],
            "Deleted expense: {$expense['description']} - ₱{$expense['amount']}"
        );
    }

    header("Location: expenses.php");
    exit;
}

// Get expenses
$expenses = $pdo->query("
    SELECT * FROM expenses
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Total expenses
$total = $pdo->query("
    SELECT COALESCE(SUM(amount), 0) FROM expenses
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Expenses</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>Expense Management</h2>
    <p>Manage Tropa Ambagan group expenses.</p>

    <a href="dashboard.php" class="btn btn-secondary mb-3">
        Back to Dashboard
    </a>

    <div class="alert alert-danger">
        <strong>Total Expenses:</strong>
        ₱<?= number_format($total, 2) ?>
    </div>

    <!-- Add Expense -->
    <div class="card mb-4">
        <div class="card-header bg-danger text-white">
            Add New Expense
        </div>

        <div class="card-body">
            <form method="POST">

                <div class="mb-3">
                    <label>Expense Description</label>
                    <input type="text" name="description"
                        class="form-control"
                        placeholder="Enter expense description"
                        required>
                </div>

                <div class="mb-3">
                    <label>Amount (₱)</label>
                    <input type="number" name="amount"
                        class="form-control"
                        min="0.01" step="0.01" required>
                </div>

                <button type="submit" name="add" class="btn btn-danger">
                    Save Expense
                </button>

            </form>
        </div>
    </div>

    <!-- Expense History -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            Expense History
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Date & Time</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($expenses as $expense): ?>
                    <tr>
                        <td><?= $expense['id'] ?></td>

                        <td><?= htmlspecialchars($expense['description']) ?></td>

                        <td>₱<?= number_format($expense['amount'], 2) ?></td>

                        <td>
                            <?= date('M d, Y - h:i:s A', strtotime($expense['expense_date'])) ?>
                        </td>

                        <td>
                            <a href="expenses.php?delete=<?= $expense['id'] ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Are you sure you want to delete this expense?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            No expenses recorded.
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
