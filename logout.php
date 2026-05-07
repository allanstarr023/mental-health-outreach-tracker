<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = moht_db();
$user = moht_current_user();
if ($user) {
    moht_audit($pdo, (int)$user['id'], 'logout', 'user', (int)$user['id']);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', (bool)($params['secure'] ?? false), true);
}
session_destroy();

moht_redirect('/mental-health-outreach-tracker/login.php');

