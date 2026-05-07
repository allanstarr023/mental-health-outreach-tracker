<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/moht/config/database.php';

function pass(string $label): void
{
    fwrite(STDOUT, "PASS: {$label}\n");
}

function fail(string $label, string $detail = ''): void
{
    fwrite(STDOUT, "FAIL: {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
    exit(1);
}

try {
    $pdo = moht_db();
    pass('PDO connection');
} catch (Throwable $e) {
    fail('PDO connection', 'Check DB credentials and database exists');
}

try {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM users WHERE deleted_at IS NULL');
    $stmt->execute();
    $row = $stmt->fetch();
    if (!is_array($row) || !isset($row['c'])) {
        fail('Query users count', 'Unexpected result');
    }
    pass('Query users count');
} catch (Throwable $e) {
    fail('Query users count', 'SQL error hidden in app; check schema');
}

try {
    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM patients WHERE deleted_at IS NULL AND next_due_date = :d');
    $stmt->execute([':d' => $today]);
    pass('Prepared statement with named params');
} catch (Throwable $e) {
    fail('Prepared statement with named params', 'PDO prepare/execute issue');
}

pass('Smoke tests completed');
