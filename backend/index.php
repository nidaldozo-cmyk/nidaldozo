<?php

$appEnvironment = strtolower((string) (getenv('APP_ENV') ?: 'development'));
$configuredOrigins = getenv('CORS_ORIGIN');
if ($configuredOrigins !== false && trim($configuredOrigins) !== '') {
    $allowedOrigins = array_values(array_filter(
        array_map('trim', explode(',', $configuredOrigins)),
        static fn(string $origin): bool => $origin !== '' && $origin !== '*'
    ));
} elseif ($appEnvironment === 'production') {
    $allowedOrigins = [];
} else {
    $allowedOrigins = [
        'http://127.0.0.1:5500',
        'http://localhost:5500',
        'http://localhost',
    ];
}
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($requestOrigin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $requestOrigin);
}
header('Vary: Origin');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/services/BaseService.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/WorkoutService.php';
require_once __DIR__ . '/services/ExerciseService.php';
require_once __DIR__ . '/services/ExternalExerciseService.php';
require_once __DIR__ . '/services/WorkoutLogService.php';
require_once __DIR__ . '/services/GoalService.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/services/Logger.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/routes/AuthRoutes.php';

foreach (['UserRoutes.php', 'WorkoutRoutes.php', 'ExerciseRoutes.php', 'ExternalExerciseRoutes.php', 'WorkoutLogRoutes.php', 'GoalRoutes.php'] as $routeFile) {
    $routePath = __DIR__ . '/routes/' . $routeFile;
    if (is_file($routePath)) {
        require_once $routePath;
    }
}

function getJsonBody(): array
{
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        throw new Exception('Request body must be valid JSON.', 400);
    }

    return $data;
}

Flight::before('start', function (): void {
    Flight::set('request.start_time', microtime(true));
});

Flight::after('start', function (): void {
    $startTime = Flight::get('request.start_time');
    $durationMs = is_float($startTime)
        ? (int) round((microtime(true) - $startTime) * 1000)
        : 0;

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $context = [
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'path' => $path,
        'status' => Flight::response()->status(),
        'duration_ms' => $durationMs,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ];

    $user = Flight::get('user');
    if (is_array($user) && isset($user['sub'])) {
        $context['user_id'] = (int) $user['sub'];
    }

    Logger::info('HTTP request', $context);
});

Flight::map('error', function (Throwable $exception): void {
    $status = $exception->getCode();
    if (!is_int($status) || $status < 400 || $status > 599) {
        $status = 500;
    }

    Logger::error($exception->getMessage(), [
        'status' => $status,
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
    ]);

    if ($status === 500 || ($status >= 500 && !in_array($status, [502, 504], true))) {
        $message = $exception->getMessage();
    } elseif (in_array($status, [502, 504], true)) {
        $message = $exception->getMessage();
    } else {
        $message = $exception->getMessage();
    }

    Flight::json(['error' => $message], $status);
    Flight::response()->send();
});

Flight::map('notFound', function (): void {
    Flight::json(['error' => 'Not found'], 404);
});

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$baseUrl = $scriptDirectory === '/' ? '' : rtrim($scriptDirectory, '/');
Flight::set('flight.base_url', $baseUrl);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$indexPrefix = $baseUrl . '/index.php';
if (strpos($requestUri, $indexPrefix) === 0) {
    $after = substr($requestUri, strlen($indexPrefix));
    $_SERVER['REQUEST_URI'] = $baseUrl . ($after === '' ? '/' : $after);
}

Flight::start();
