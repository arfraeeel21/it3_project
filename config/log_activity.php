<?php
function logActivity($pdo, $user_id, $action) {
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action)
        VALUES (?, ?)
    ");

    $stmt->execute([$user_id, $action]);
}
?>