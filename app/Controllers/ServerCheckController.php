<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Repositories\ServerCheckRepository;
use App\Repositories\ServerRepository;
use Throwable;

final class ServerCheckController
{
    public function __construct(
        private readonly ServerCheckRepository $serverCheckRepository,
        private readonly ServerRepository $serverRepository
    ) {
    }

    public function indexByServerId(int $serverId): void
    {
        try {
            $server = $this->serverRepository->findById($serverId);
            if ($server === null) {
                Response::json(['error' => 'Server not found.'], 404);
                return;
            }

            $checks = $this->serverCheckRepository->findByServerId($serverId);
            Response::json($checks, 200);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }
}

