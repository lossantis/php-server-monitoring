<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\ServerService;
use PDOException;
use Throwable;

final class ServerController
{
    public function __construct(
        private readonly ServerService $serverService,
        private readonly Request $request
    ) {
    }

    public function index(): void
    {
        try {
            Response::json($this->serverService->listServers(), 200);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }

    public function show(int $id): void
    {
        try {
            $server = $this->serverService->getServer($id);
            if ($server === null) {
                Response::json(['error' => 'Server not found.'], 404);
                return;
            }

            Response::json($server, 200);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }

    public function store(): void
    {
        try {
            $result = $this->serverService->createServer($this->request->json());

            if (isset($result['errors'])) {
                Response::json(['errors' => $result['errors']], 400);
                return;
            }

            $response = $result['server'];
            if (isset($result['generated_public_key']) && $result['generated_public_key'] !== null && is_array($response)) {
                $response['generated_public_key'] = $result['generated_public_key'];
            }

            Response::json($response, 201);
        } catch (PDOException $exception) {
            $this->handlePdoError($exception);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }

    public function update(int $id): void
    {
        try {
            $result = $this->serverService->updateServer($id, $this->request->json());

            if (isset($result['not_found'])) {
                Response::json(['error' => 'Server not found.'], 404);
                return;
            }

            if (isset($result['errors'])) {
                Response::json(['errors' => $result['errors']], 400);
                return;
            }

            $response = $result['server'];
            if (isset($result['generated_public_key']) && $result['generated_public_key'] !== null && is_array($response)) {
                $response['generated_public_key'] = $result['generated_public_key'];
            }

            Response::json($response, 200);
        } catch (PDOException $exception) {
            $this->handlePdoError($exception);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }

    public function destroy(int $id): void
    {
        try {
            $deleted = $this->serverService->deleteServer($id);
            if (!$deleted) {
                Response::json(['error' => 'Server not found.'], 404);
                return;
            }

            Response::json(['message' => 'Server deleted successfully.'], 200);
        } catch (Throwable $exception) {
            Response::json(['error' => 'Internal server error.'], 500);
        }
    }

    private function handlePdoError(PDOException $exception): void
    {
        $isConstraintError = isset($exception->errorInfo[0]) && $exception->errorInfo[0] === '23000';

        if ($isConstraintError) {
            Response::json(['error' => 'Database constraint violation.'], 400);
            return;
        }

        Response::json(['error' => 'Internal server error.'], 500);
    }
}

