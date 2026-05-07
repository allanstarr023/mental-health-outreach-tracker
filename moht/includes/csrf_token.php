<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';

function moht_csrf_field_html(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function moht_csrf_from_header(): string
{
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return $token;
}

function moht_require_csrf_ajax(): void
{
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }

    $token = moht_csrf_from_header();
    if ($token === '') {
        $token = (string)($_POST['csrf_token'] ?? '');
    }

    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }
}
