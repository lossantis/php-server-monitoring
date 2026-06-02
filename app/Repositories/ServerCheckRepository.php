<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ServerCheck;
use PDO;

final class ServerCheckRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function save(ServerCheck $check): void
    {
        $sql = <<<'SQL'
            INSERT INTO server_checks (
                server_id,
                is_online,
                web_process_running,
                cpu_usage,
                memory_usage,
                http_status_code,
                response_time_ms,
                status,
                error_message
            ) VALUES (
                :server_id,
                :is_online,
                :web_process_running,
                :cpu_usage,
                :memory_usage,
                :http_status_code,
                :response_time_ms,
                :status,
                :error_message
            )
        SQL;

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            'server_id' => $check->serverId,
            'is_online' => $check->isOnline ? 1 : 0,
            'web_process_running' => $check->webProcessRunning === null ? null : (int) $check->webProcessRunning,
            'cpu_usage' => $check->cpuUsage,
            'memory_usage' => $check->memoryUsage,
            'http_status_code' => $check->httpStatusCode,
            'response_time_ms' => $check->responseTimeMs,
            'status' => $check->status,
            'error_message' => $check->errorMessage,
        ]);
    }

    public function findByServerId(int $serverId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM server_checks WHERE server_id = :server_id ORDER BY checked_at DESC, id DESC'
        );
        $statement->execute(['server_id' => $serverId]);

        return $statement->fetchAll();
    }
}


