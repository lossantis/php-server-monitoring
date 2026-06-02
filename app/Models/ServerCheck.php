<?php

declare(strict_types=1);

namespace App\Models;

final class ServerCheck
{
    public function __construct(
        public ?int $id,
        public int $serverId,
        public bool $isOnline,
        public ?bool $webProcessRunning,
        public ?float $cpuUsage,
        public ?float $memoryUsage,
        public ?int $httpStatusCode,
        public ?int $responseTimeMs,
        public string $status,
        public ?string $errorMessage,
        public ?string $checkedAt = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'server_id' => $this->serverId,
            'is_online' => $this->isOnline ? 1 : 0,
            'web_process_running' => $this->webProcessRunning === null ? null : (int) $this->webProcessRunning,
            'cpu_usage' => $this->cpuUsage,
            'memory_usage' => $this->memoryUsage,
            'http_status_code' => $this->httpStatusCode,
            'response_time_ms' => $this->responseTimeMs,
            'status' => $this->status,
            'error_message' => $this->errorMessage,
            'checked_at' => $this->checkedAt,
        ];
    }
}

