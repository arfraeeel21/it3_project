<?php
require_once(__DIR__ . '/../config/auth.php');
require_once(__DIR__ . '/../config/database.php');

if (empty($_GET['state']) || empty($_SESSION['oauth_state']) ||
    !hash_equals($_SESSION['oauth_state'], $_GET['state'])) {
    die('Invalid OAuth state.');
}
unset($_SESSION['oauth_state']);

if (empty($_GET['code'])) {
    header('Location: ' . BASE_URL . '/login.php?error=oauth');
    exit;
}

try {
    $client = new Google\Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);

    $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $payload = $client->verifyIdToken();

    if (!$payload || empty($payload['email_verified'])) {
        throw new Exception('Unverified Google account');
    }

    $googleId = $payload['sub'];
    $email    = $payload['email'];
    $name     = $payload['name'] ?? 'google_user';
    $avatar   = $payload['picture'] ?? null;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare('UPDATE users SET google_id = ?, auth_provider = ?, avatar_url = ? WHERE id = ?')
                ->execute([$googleId, 'google', $avatar, $user['id']]);
        }
    }

    if (!$user) {
        $base = preg_replace('/[^a-z0-9_]/', '', strtolower($name)) ?: 'guser';
        $base = substr($base, 0, 14);
        $username = $base;
        for ($i = 1; ; $i++) {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
            $chk->execute([$username]);
            if (!$chk->fetchColumn()) break;
            $username = $base . $i;
        }

        $defaultPassword = password_hash('password123', PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO users (email, username, password, google_id, auth_provider, avatar_url, role)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$email, $username, $defaultPassword, $googleId, 'google', $avatar, 'member']);

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$pdo->lastInsertId()]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$user) throw new Exception('Failed to create user');

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user']    = $user['username'];
    $_SESSION['role']    = $user['role'];

    session_regenerate_id(true);

    require_once(__DIR__ . '/../config/log_activity.php');
    logActivity($pdo, $_SESSION['user_id'], 'login_google');

    if ($user['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
    exit;
} catch (Throwable $e) {
    echo "<h1>OAuth Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    exit;
}
