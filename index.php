
<?php
require_once 'config/database.php';
require_once 'config/auth.php';

memberOnly();

echo "Logged User ID: " . $_SESSION['user_id'];

// Get member
$stmt = $pdo->prepare("SELECT id FROM members WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("Member profile not found.");
}

// Get events
$events = $pdo->query("
    SELECT * FROM events
    ORDER BY event_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get payments
$stmt = $pdo->prepare("
    SELECT * FROM payments
    WHERE member_id = ?
    ORDER BY payment_date DESC
");
$stmt->execute([$member['id']]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total paid
$totalPaid = array_sum(array_column($payments, 'amount_paid'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Dashboard | Tropa Ambagan</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
* {
    font-family: 'Segoe UI', sans-serif;
}

body {
    background: #f4f6fb;
    margin: 0;
}

/* Sidebar */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #14213d;
    position: fixed;
    padding: 25px 18px;
    color: white;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 10px;
    transition: .3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.sidebar i {
    margin-right: 12px;
}

/* Main */
.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.welcome {
    font-weight: 700;
    color: #14213d;
}

/* Cards */
.stat-card {
    background: white;
    border: none;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: #dbeafe;
    color: #2563eb;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.stat-card h3 {
    font-weight: bold;
    margin-top: 15px;
    color: #14213d;
}

/* Event */
.event-card {
    background: white;
    border: none;
    border-radius: 16px;
    padding: 22px;
    height: 100%;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    transition: .3s;
}

.event-card:hover {
    transform: translateY(-5px);
}

.event-date {
    color: #2563eb;
    font-size: 14px;
    font-weight: 600;
}

.ambagan {
    color: #16a34a;
    font-size: 23px;
    font-weight: bold;
}

/* Table */
.table-card {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.table th {
    background: #f1f5f9;
    color: #475569;
    font-size: 13px;
    text-transform: uppercase;
}

.table td, .table th {
    padding: 15px;
}

.logout {
    position: absolute;
    bottom: 25px;
    left: 18px;
    right: 18px;
}

@media(max-width: 768px) {
    .sidebar {
        width: 70px;
        padding: 20px 10px;
    }

    .sidebar .brand span,
    .sidebar a span {
        display: none;
    }

    .sidebar a {
        text-align: center;
    }

    .sidebar i {
        margin: 0;
    }

    .main {
        margin-left: 70px;
        padding: 18px;
    }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <div class="brand">
        <i class="bi bi-people-fill"></i>
        <span>Tropa Ambagan</span>
    </div>

    <a href="index.php" class="active">
        <i class="bi bi-grid"></i>
        <span>Dashboard</span>
    </a>

    <a href="#events">
        <i class="bi bi-calendar-event"></i>
        <span>Events & Ambagan</span>
    </a>

    <a href="#payments">
        <i class="bi bi-wallet2"></i>
        <span>Payment History</span>
    </a>

    <div class="logout">
        <a href="logout.php">
            <i class="bi bi-box-arrow-left"></i>
            <span>Logout</span>
        </a>
    </div>

</div>

<!-- Main Content -->
<div class="main">

    <div class="topbar">
        <div>
            <h2 class="welcome">Dashboard</h2>
            <p class="text-secondary mb-0">
                Welcome back, <?= htmlspecialchars($_SESSION['user']) ?>!
            </p>
        </div>

        <div class="bg-white rounded-circle p-3 shadow-sm">
            <i class="bi bi-person-fill fs-4 text-primary"></i>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row g-4 mb-5">

        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>

                <p class="text-secondary mt-3 mb-1">Total Amount Paid</p>

                <h3>₱<?= number_format($totalPaid, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar-check"></i>
                </div>

                <p class="text-secondary mt-3 mb-1">Available Events</p>

                <h3><?= count($events) ?></h3>
            </div>
        </div>

    </div>

    <!-- Events -->
    <section id="events" class="mb-5">

        <h4 class="fw-bold mb-4">
            <i class="bi bi-calendar-event text-primary"></i>
            Events & Ambagan
        </h4>

        <div class="row g-4">

            <?php foreach ($events as $event): ?>

            <div class="col-md-6 col-lg-4">

                <div class="event-card">

                    <div class="event-date mb-3">
                        <i class="bi bi-calendar3"></i>
                        <?= htmlspecialchars($event['event_date']) ?>
                    </div>

                    <h5 class="fw-bold">
                        <?= htmlspecialchars($event['event_name']) ?>
                    </h5>

                    <p class="text-secondary">
                        <?= htmlspecialchars($event['description'] ?? '') ?>
                    </p>

                    <hr>

                    <small class="text-secondary">Required Ambagan</small>

                    <div class="ambagan">
                        ₱<?= number_format($event['ambagan'], 2) ?>
                    </div>

                </div>

            </div>

            <?php endforeach; ?>

            <?php if (empty($events)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        No events available at the moment.
                    </div>
                </div>
            <?php endif; ?>

        </div>

    </section>

    <!-- Payment History -->
    <section id="payments">

        <h4 class="fw-bold mb-4">
            <i class="bi bi-wallet2 text-primary"></i>
            My Payment History
        </h4>

        <div class="table-card">

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount Paid</th>
                            <th>Payment Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($payments as $index => $payment): ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td class="fw-bold text-success">
                                ₱<?= number_format($payment['amount_paid'], 2) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment['payment_date']) ?>
                            </td>

                            <td>
                                <span class="badge bg-success-subtle text-success">
                                    Recorded
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary">
                                No payment records found.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

    <footer class="text-center text-secondary mt-5">
        <small>© <?= date('Y') ?> Tropa Ambagan System</small>
    </footer>

</div>

</body>
</html>
