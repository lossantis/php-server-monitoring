<?php

declare(strict_types=1);

namespace App\Models;

final class Server
{
    public function __construct(
        public ?int $id,
        public string $name,
        public ?string $description,
        public ?string $hostname,
        public ?string $ipAddress,
        public string $connectionType,
        public ?string $sshUser,
        public ?int $sshPort,
        public ?string $sshKeyPath,
        public ?string $dockerContainerName,
        public ?string $url,
        public ?string $webServerType,
        public bool $isActive,
        public bool $monitorUsage
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'hostname' => $this->hostname,
            'ip_address' => $this->ipAddress,
            'connection_type' => $this->connectionType,
            'ssh_user' => $this->sshUser,
            'ssh_port' => $this->sshPort,
            'ssh_key_path' => $this->sshKeyPath,
            'docker_container_name' => $this->dockerContainerName,
            'url' => $this->url,
            'web_server_type' => $this->webServerType,
            'is_active' => $this->isActive ? 1 : 0,
            'monitor_usage' => $this->monitorUsage ? 1 : 0,
        ];
    }
}

