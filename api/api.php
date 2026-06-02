<?php

declare(strict_types=1);

use App\Http\Response;

$container = require dirname(__DIR__) . '/app/bootstrap.php';

$serverController = $container['serverController'];
$serverCheckController = $container['serverCheckController'];
$monitoringController = $container['monitoringController'];

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

$path = preg_replace('#^/api/api\.php#', '/api', $path) ?? $path;
$path = preg_replace('#^/api#', '', $path) ?? $path;
$path = $path === '' ? '/' : $path;

try {
    if ($method === 'GET' && $path === '/servers') {
        $serverController->index();
        return;
    }

    if ($method === 'POST' && $path === '/servers') {
        $serverController->store();
        return;
    }

    if ($method === 'GET' && preg_match('#^/servers/(\d+)$#', $path, $matches) === 1) {
        $serverController->show((int) $matches[1]);
        return;
    }

    if ($method === 'PUT' && preg_match('#^/servers/(\d+)$#', $path, $matches) === 1) {
        $serverController->update((int) $matches[1]);
        return;
    }

    if ($method === 'DELETE' && preg_match('#^/servers/(\d+)$#', $path, $matches) === 1) {
        $serverController->destroy((int) $matches[1]);
        return;
    }

    if ($method === 'GET' && preg_match('#^/servers/(\d+)/checks$#', $path, $matches) === 1) {
        $serverCheckController->indexByServerId((int) $matches[1]);
        return;
    }

    if ($method === 'POST' && $path === '/monitoring/run') {
        $monitoringController->run();
        return;
    }

    Response::json(['error' => 'Route not found.'], 404);
} catch (Throwable $exception) {
    Response::json(['error' => 'Internal server error.'], 500);
}

