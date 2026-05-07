<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

function moht_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbHost = (string)(getenv('DB_HOST') ?: '127.0.0.1');
    $dbName = (string)(getenv('DB_NAME') ?: 'quantwr6_moht');
    $dbUser = (string)(getenv('DB_USER') ?: 'root');
    $dbPass = (string)(getenv('DB_PASS') ?: '');

    try {
        $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $e) {
        error_log('MOHT database connection failed');
        throw new RuntimeException('Database connection failed.');
    }

    return $pdo;
}

function moht_audit(PDO $pdo, ?int $userId, string $action, string $entity, ?int $entityId, array $meta = []): void
{
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $metaJson = $meta ? json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;

    $stmt = $pdo->prepare('
        INSERT INTO audit_logs (user_id, action, entity, entity_id, ip, user_agent, meta_json)
        VALUES (:user_id, :action, :entity, :entity_id, :ip, :user_agent, :meta_json)
    ');
    $stmt->execute([
        ':user_id' => $userId,
        ':action' => $action,
        ':entity' => $entity,
        ':entity_id' => $entityId,
        ':ip' => $ip ?: null,
        ':user_agent' => $ua ?: null,
        ':meta_json' => $metaJson,
    ]);
}
