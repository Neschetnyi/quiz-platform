<?php

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !in_array(
        $_SERVER['HTTP_HOST'] ?? '',
        ['localhost:8000', '127.0.0.1:8000'],
        true
    ),
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/bootstrap.php';

$routes = require __DIR__ . '/../routes/api.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$routeKey = $method . ' ' . $path;

if (isset($routes[$routeKey])) {
    $routes[$routeKey]();
    exit;
}

http_response_code(404);

echo json_encode([
    'status' => 'error',
    'message' => 'Route not found',
], JSON_UNESCAPED_UNICODE);
