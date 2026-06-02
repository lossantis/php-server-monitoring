<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Services\MonitoringService;
use Throwable;

final class MonitoringController
{
	public function __construct(private readonly MonitoringService $monitoringService)
	{
	}

	public function run(): void
	{
		try {
			$summary = $this->monitoringService->run();

			Response::json([
				'message' => 'Monitoring run completed.',
				'summary' => $summary,
			], 200);
		} catch (Throwable $exception) {
			Response::json(['error' => 'Internal server error.'], 500);
		}
	}
}

