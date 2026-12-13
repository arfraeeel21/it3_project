
<?php
require_once '../config/database.php';
require_once '../config/auth.php';

adminOnly();

// Dashboard totals
$members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$income = $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
$expenses = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$balance = $income - $expenses;

// Monthly chart data
$labels = [];
$incomeData = [];
$expenseData = [];

for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $labels[] = date('M', strtotime($month));

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount_paid),0)
        FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $incomeData[] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount),0)
        FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $expenseData[] = (float)$stmt->fetchColumn();
}

// Recent transactions
$recent = $pdo->query("
    SELECT item, amount, trans_date, type FROM (
        SELECT members.name AS item, payments.amount_paid AS amount,
        payments.payment_date AS trans_date, 'Contribution' AS type
        FROM payments
        JOIN members ON payments.member_id = members.id

        UNION ALL

        SELECT description AS item, amount,
        expense_date AS trans_date, 'Expense' AS type
        FROM expenses
    ) AS transactions
    ORDER BY trans_date DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tropa Ambagan Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    background: #172b4d;
    color: white;
    padding: 25px 15px;
}

.sidebar h4 {
    margin-bottom: 30px;
    text-align: center;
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

.stat-card, .content-card {
    background: white;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 8px #00000010;
}

.stat-card {
    border-left: 4px solid #1976d2;
}

.stat-card h6 {
    color: #777;
}

.stat-card h2 {
    margin: 12px 0 0;
    font-weight: bold;
}

.content-card {
    margin-top: 25px;
}

@media(max-width: 768px) {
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

<!-- SIDEBAR -->
<div class="sidebar">
    <h4>Tropa Ambagan</h4>

    <a href="users.php">Manage Users</a>

    <a href="dashboard.php" class="active">
        <span class="material-icons align-middle">dashboard</span> Dashboard
    </a>

    <a href="members.php">
        <span class="material-icons align-middle">groups</span> Members
    </a>

    <a href="contributions.php">
        <span class="material-icons align-middle">payments</span> Contributions
    </a>

    <a href="expenses.php">
        <span class="material-icons align-middle">receipt</span> Expenses
    </a>

    <a href="events.php">
        <span class="material-icons align-middle">event</span> Events
    </a>

    <a href="transactions.php">
        <span class="material-icons align-middle">history</span> Transactions
    </a>

    <a href="activity_logs.php">
        <span class="material-icons align-middle">list_alt</span> Activity Logs
    </a>

    <a href="../logout.php" class="mt-4">
        <span class="material-icons align-middle">logout</span> Logout
    </a>
</div>

<!-- MAIN CONTENT -->
<div class="main">

    <h2>Admin Dashboard</h2>
    <p class="text-muted">Welcome to Tropa Ambagan Management System!</p>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mt-3">

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <h6>Total Members</h6>
                <h2><?= $members ?></h2>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card" style="border-color:#4caf50">
                <h6>Total Contributions</h6>
                <h2>₱<?= number_format($income,2) ?></h2>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card" style="border-color:#ff9800">
                <h6>Total Expenses</h6>
                <h2>₱<?= number_format($expenses,2) ?></h2>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card" style="border-color:#f44336">
                <h6>Remaining Balance</h6>
                <h2>₱<?= number_format($balance,2) ?></h2>
            </div>
        </div>

    </div>

    <!-- CHART -->
    <div class="content-card">
        <h5 class="mb-4">Monthly Financial Overview</h5>
        <canvas id="financeChart" height="100"></canvas>
    </div>

    <!-- RECENT TRANSACTIONS -->
    <div class="content-card">
        <h5 class="mb-3">Recent Transactions</h5>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['item']) ?></td>
                        <td>
                            <span class="badge <?= $row['type'] === 'Contribution' ? 'bg-success' : 'bg-danger' ?>">
                                <?= $row['type'] ?>
                            </span>
                        </td>
                        <td>₱<?= number_format($row['amount'],2) ?></td>
                        <td><?= htmlspecialchars($row['trans_date']) ?></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($recent)): ?>
                    <tr>
                        <td colspan="4" class="text-center">No transactions yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
new Chart(document.getElementById('financeChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            {
                label: 'Contributions',
                data: <?= json_encode($incomeData) ?>,
                backgroundColor: '#4caf50'
            },
            {
                label: 'Expenses',
                data: <?= json_encode($expenseData) ?>,
                backgroundColor: '#f44336'
            }
        ]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

</body>
</html>
