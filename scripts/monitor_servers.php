<?php

declare(strict_types=1);

use App\Services\MonitoringService;

$container = require dirname(__DIR__) . '/app/bootstrap.php';

$monitoringService = $container['monitoringService'] ?? null;

if (!$monitoringService instanceof MonitoringService) {
    fwrite(STDERR, "Monitoring service is not available.\n");
    exit(1);
}

try {
    $summary = $monitoringService->run();

    echo json_encode([
        'message' => 'Monitoring run completed.',
        'summary' => $summary,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("Monitoring run failed: %s\n", $exception->getMessage()));
    exit(1);
}

