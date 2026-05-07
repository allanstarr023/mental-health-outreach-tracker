<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';

function moht_api_require_auth(): void
{
    if (!moht_current_user()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

function moht_api_require_role(array $roles): void
{
    $user = moht_current_user();
    if (!$user) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    if (!in_array((string)$user['role'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
}
