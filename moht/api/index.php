<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/dueDateService.php';
require_once __DIR__ . '/../includes/csrf_token.php';
require_once __DIR__ . '/../middleware/authMiddleware.php';
require_once __DIR__ . '/../controllers/authController.php';
require_once __DIR__ . '/../controllers/patientController.php';
require_once __DIR__ . '/../controllers/visitController.php';
require_once __DIR__ . '/../controllers/calendarController.php';
require_once __DIR__ . '/../routes/authRoutes.php';
require_once __DIR__ . '/../routes/patientRoutes.php';
require_once __DIR__ . '/../routes/visitRoutes.php';
require_once __DIR__ . '/../routes/calendarRoutes.php';

header('Content-Type: application/json; charset=utf-8');

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$rawUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($rawUri, PHP_URL_PATH);
$basePath = moht_base_path();

if (is_string($path) && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath));
}

$path = is_string($path) ? $path : '/';

function moht_route_match(string $path, string $routePath, array &$params): bool
{
    if (strpos($routePath, ':') === false) {
        if ($path === $routePath) {
            $params = [];
            return true;
        }
        return false;
    }

    $paramNames = [];
    $pattern = preg_replace_callback('/\:([A-Za-z_][A-Za-z0-9_]*)/', function ($m) use (&$paramNames) {
        $paramNames[] = $m[1];
        return '(\d+)';
    }, preg_quote($routePath, '#'));

    if (!is_string($pattern)) {
        return false;
    }

    $pattern = '#^' . $pattern . '$#';
    if (!preg_match($pattern, $path, $m)) {
        return false;
    }

    $params = [];
    for ($i = 0; $i < count($paramNames); $i++) {
        $params[$paramNames[$i]] = (int)$m[$i + 1];
    }
    return true;
}

function moht_api_read_json(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    return $data;
}

function moht_api_ok(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function moht_api_error(string $message, int $status = 400, array $details = []): void
{
    http_response_code($status);
    $body = ['error' => $message];
    if ($details) {
        $body['details'] = $details;
    }
    echo json_encode($body);
    exit;
}

try {
    $routes = array_merge(
        moht_auth_routes(),
        moht_patient_routes(),
        moht_visit_routes(),
        moht_calendar_routes()
    );

    foreach ($routes as $r) {
        if (!is_array($r) || ($r['method'] ?? '') !== $method) {
            continue;
        }

        $params = [];
        if (!moht_route_match($path, (string)($r['path'] ?? ''), $params)) {
            continue;
        }

        if (!empty($r['auth'])) {
            moht_api_require_auth();
            if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                moht_require_csrf_ajax();
            }
        }
        if (!empty($r['roles']) && is_array($r['roles'])) {
            moht_api_require_role($r['roles']);
        }

        $handler = $r['handler'] ?? null;
        if (!is_callable($handler)) {
            moht_api_error('Route misconfigured', 500);
        }

        $input = null;
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            $input = moht_api_read_json();
        }

        $result = $handler($params, $_GET, $input);
        if (is_array($result) && array_key_exists('error', $result) && http_response_code() < 400) {
            http_response_code(400);
        }
        moht_api_ok(is_array($result) ? $result : ['ok' => true], (int)($r['status'] ?? 200));
    }

    moht_api_error('Not Found', 404);
} catch (Throwable $e) {
    moht_api_error('Internal Server Error', 500);
}
