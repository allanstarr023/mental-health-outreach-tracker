<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/authMiddleware.php';

function moht_auth_login(array $body): array
{
    $email = trim((string)($body['email'] ?? ''));
    $password = (string)($body['password'] ?? '');

    if ($email === '' || $password === '') {
        http_response_code(422);
        return ['error' => 'Email and password are required.'];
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
        http_response_code(401);
        return ['error' => 'Invalid credentials.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['email'] = (string)$user['email'];
    $_SESSION['full_name'] = (string)($user['full_name'] ?? '');
    $_SESSION['role'] = (string)$user['role'];

    moht_audit($pdo, (int)$user['id'], 'login', 'user', (int)$user['id']);

    return [
        'user' => [
            'id' => (int)$user['id'],
            'email' => (string)$user['email'],
            'full_name' => (string)($user['full_name'] ?? ''),
            'role' => (string)$user['role'],
        ],
    ];
}

function moht_auth_register(array $body): array
{
    $pdo = moht_db();

    $countStmt = $pdo->query('SELECT COUNT(*) AS c FROM users WHERE deleted_at IS NULL');
    $row = $countStmt->fetch();
    $userCount = $row ? (int)$row['c'] : 0;

    if ($userCount > 0) {
        moht_api_require_role(['admin']);
    }

    $email = trim((string)($body['email'] ?? ''));
    $fullName = trim((string)($body['full_name'] ?? ''));
    $password = (string)($body['password'] ?? '');
    $role = (string)($body['role'] ?? ($userCount === 0 ? 'admin' : 'officer'));

    if ($email === '' || $password === '' || $fullName === '') {
        http_response_code(422);
        return ['error' => 'Full name, email and password are required.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        return ['error' => 'Invalid email.'];
    }
    if (!in_array($role, ['admin', 'officer', 'supervisor'], true)) {
        http_response_code(422);
        return ['error' => 'Invalid role.'];
    }
    if (strlen($password) < 8) {
        http_response_code(422);
        return ['error' => 'Password must be at least 8 characters.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare('
      INSERT INTO users (email, password_hash, full_name, role, active_status)
      VALUES (:email, :password_hash, :full_name, :role, 1)
    ');

    try {
        $ins->execute([
            ':email' => $email,
            ':password_hash' => $hash,
            ':full_name' => $fullName,
            ':role' => $role,
        ]);
    } catch (Throwable $e) {
        http_response_code(409);
        return ['error' => 'Email already exists.'];
    }

    $newId = (int)$pdo->lastInsertId();
    $actor = moht_current_user();
    moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'create', 'user', $newId, ['email' => $email, 'role' => $role]);

    return [
        'user' => [
            'id' => $newId,
            'email' => $email,
            'full_name' => $fullName,
            'role' => $role,
        ],
    ];
}

