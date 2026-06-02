<?php

declare(strict_types=1);

use App\Controllers\ServerCheckController;
use App\Controllers\MonitoringController;
use App\Controllers\ServerController;
use App\Database;
use App\Http\Request;
use App\Repositories\ServerCheckRepository;
use App\Repositories\ServerRepository;
use App\Services\MonitoringService;
use App\Services\ServerService;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $filePath = __DIR__ . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($filePath)) {
        require_once $filePath;
    }
});

$pdo = Database::getConnection();

$serverRepository = new ServerRepository($pdo);
$serverCheckRepository = new ServerCheckRepository($pdo);
$serverService = new ServerService($serverRepository);
$monitoringService = new MonitoringService($serverRepository, $serverCheckRepository);
$request = new Request();

return [
    'serverController' => new ServerController($serverService, $request),
    'serverCheckController' => new ServerCheckController($serverCheckRepository, $serverRepository),
    'monitoringController' => new MonitoringController($monitoringService),
    'monitoringService' => $monitoringService,
];

