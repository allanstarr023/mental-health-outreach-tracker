<?php

declare(strict_types=1);

function moht_json_no_cache(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function moht_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function moht_json_ok(array $payload = [], int $status = 200): void
{
    moht_json_no_cache();
    http_response_code($status);
    echo json_encode(['ok' => true] + $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function moht_json_error(string $message, int $status = 400, array $details = []): void
{
    moht_json_no_cache();
    http_response_code($status);
    $body = ['ok' => false, 'error' => $message];
    if ($details) {
        $body['details'] = $details;
    }
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function moht_require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        moht_json_error('Method Not Allowed', 405);
    }
}
