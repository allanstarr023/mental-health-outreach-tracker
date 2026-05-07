<?php

declare(strict_types=1);

function moht_base_path(): string
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($script, '/moht/');
    if ($pos !== false) {
        return substr($script, 0, $pos + 5);
    }
    if (str_ends_with($script, '/moht')) {
        return $script;
    }
    return '/moht';
}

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

    $timeoutSeconds = (int)(getenv('MOHT_SESSION_TIMEOUT') ?: 1800);
    if ($timeoutSeconds < 300) {
        $timeoutSeconds = 300;
    }

    $now = time();
    if (!empty($_SESSION['user_id'])) {
        $last = (int)($_SESSION['__last_activity'] ?? $now);
        if (($now - $last) > $timeoutSeconds) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
            }
            session_destroy();
            session_start();
        }
        $_SESSION['__last_activity'] = $now;
    } else {
        $_SESSION['__last_activity'] = $now;
    }

    if (!isset($_SESSION['__regen_at'])) {
        $_SESSION['__regen_at'] = time();
    } elseif ((time() - (int)$_SESSION['__regen_at']) > 900) {
        session_regenerate_id(true);
        $_SESSION['__regen_at'] = time();
    }
}

if (PHP_SAPI !== 'cli') {
    moht_start_secure_session();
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
        header('Location: ' . moht_base_path() . '/auth/login.php');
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
        $y = (int)$dt->format('Y');
        $m = (int)$dt->format('n');
        $d = (int)$dt->format('j');

        $targetY = $y;
        $targetM = $m + 1;
        if ($targetM === 13) {
            $targetM = 1;
            $targetY++;
        }

        $lastDay = (int)(new DateTimeImmutable(sprintf('%04d-%02d-01', $targetY, $targetM), new DateTimeZone('UTC')))
            ->modify('last day of this month')
            ->format('j');

        $day = min($d, $lastDay);
        return sprintf('%04d-%02d-%02d', $targetY, $targetM, $day);
    }
    if ($frequency === 'bi_weekly') {
        return $dt->modify('+14 days')->format('Y-m-d');
    }
    if ($frequency === 'tri_weekly') {
        return $dt->modify('+21 days')->format('Y-m-d');
    }

    throw new RuntimeException('Invalid frequency.');
}
