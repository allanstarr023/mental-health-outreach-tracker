<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response_helpers.php';
require_once __DIR__ . '/../includes/csrf_token.php';

moht_require_post();
moht_require_csrf_ajax();

try {
    $body = moht_read_json_body();
    $email = trim((string)($body['email'] ?? ($_POST['email'] ?? '')));
    $password = (string)($body['password'] ?? ($_POST['password'] ?? ''));

    if ($email === '' || $password === '') {
        moht_json_error('Email and password are required.', 422);
    }

    $pdo = moht_db();
    $stmt = $pdo->prepare('
      SELECT id, email, password_hash, full_name, role, active_status, deleted_at
      FROM users
      WHERE email = :email
      LIMIT 1
    ');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (
        !$user
        || $user['deleted_at'] !== null
        || !(int)$user['active_status']
        || !password_verify($password, (string)$user['password_hash'])
    ) {
        moht_audit($pdo, null, 'login_failed', 'user', null, ['email' => $email]);
        moht_json_error('Invalid credentials.', 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['email'] = (string)$user['email'];
    $_SESSION['full_name'] = (string)($user['full_name'] ?? '');
    $_SESSION['role'] = (string)$user['role'];
    $_SESSION['__regen_at'] = time();
    $_SESSION['__last_activity'] = time();

    moht_audit($pdo, (int)$user['id'], 'login', 'user', (int)$user['id']);
    moht_json_ok([
        'user' => [
            'id' => (int)$user['id'],
            'full_name' => (string)($user['full_name'] ?? ''),
            'role' => (string)$user['role'],
        ],
        'redirect' => moht_base_path() . '/dashboard/index.php',
    ]);
} catch (Throwable $e) {
    error_log('MOHT ajax login failed');
    moht_json_error('Internal Server Error', 500);
}
