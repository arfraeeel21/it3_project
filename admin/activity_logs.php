<?php
require_once '../config/database.php';
require_once '../config/auth.php';
adminOnly();

$logs = $pdo->query("
    SELECT activity_logs.*, users.username
    FROM activity_logs
    JOIN users ON activity_logs.user_id = users.id
    ORDER BY activity_logs.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <h2>Activity Logs</h2>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Username</th>
                <th>Action</th>
                <th>Date & Time</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= htmlspecialchars($log['username']) ?></td>
                <td><?= htmlspecialchars($log['action']) ?></td>
                <td>
                    <?= date('M d, Y h:i:s A', strtotime($log['created_at'])) ?>
                </td>
            </tr>
            <?php endforeach; ?>

            <?php if (empty($logs)): ?>
            <tr>
                <td colspan="3" class="text-center">No activity recorded.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>