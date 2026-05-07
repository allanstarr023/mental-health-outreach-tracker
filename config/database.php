<?php

declare(strict_types=1);

function moht_start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_name('moht_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if (!isset($_SESSION['__regen_at'])) {
        $_SESSION['__regen_at'] = time();
    } elseif ((time() - (int)$_SESSION['__regen_at']) > 900) {
        session_regenerate_id(true);
        $_SESSION['__regen_at'] = time();
    }
}

moht_start_secure_session();

function moht_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbHost = '127.0.0.1';
    $dbName = 'quantwr6_moht';
    $dbUser = 'quantwr6_root';
    $dbPass = 'A@cptr151';

    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function moht_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function moht_require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }
}

function moht_is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function moht_current_user(): ?array
{
    if (!moht_is_logged_in()) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'email' => (string)($_SESSION['email'] ?? ''),
        'full_name' => (string)($_SESSION['full_name'] ?? ''),
        'role' => (string)($_SESSION['role'] ?? ''),
    ];
}

function moht_require_login(): void
{
    if (!moht_is_logged_in()) {
        header('Location: /mental-health-outreach-tracker/login.php');
        exit;
    }
}

function moht_has_role(array $roles): bool
{
    $user = moht_current_user();
    if (!$user) {
        return false;
    }
    return in_array($user['role'], $roles, true);
}

function moht_require_role(array $roles): void
{
    if (!moht_has_role($roles)) {
        http_response_code(403);
        exit('Forbidden');
    }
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

function moht_redirect(string $path): void
{
    header("Location: {$path}");
    exit;
}

function moht_flash_set(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function moht_flash_get(string $key): ?string
{
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($value) ? $value : null;
}

function moht_calc_next_due_date(string $visitDateYmd, string $frequency): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $visitDateYmd, new DateTimeZone('UTC'));
    if (!$dt) {
        throw new RuntimeException('Invalid visit date.');
    }

    if ($frequency === 'monthly') {
        return $dt->modify('+1 month')->format('Y-m-d');
    }
    if ($frequency === 'bi-weekly') {
        return $dt->modify('+14 days')->format('Y-m-d');
    }
    if ($frequency === 'tri-weekly') {
        return $dt->modify('+21 days')->format('Y-m-d');
    }

    throw new RuntimeException('Invalid frequency.');
}
