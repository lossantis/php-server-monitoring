<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Server;
use App\Repositories\ServerRepository;

final class ServerService
{
    private const ALLOWED_CONNECTION_TYPES = ['ssh', 'docker', 'http'];

    public function __construct(private readonly ServerRepository $serverRepository)
    {
    }

    public function listServers(): array
    {
        return $this->serverRepository->findAllWithLastCheck();
    }

    public function getServer(int $id): ?array
    {
        return $this->serverRepository->findById($id);
    }

    public function createServer(array $input): array
    {
        $errors = $this->validate($input);
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $server = $this->buildServer($input);
        $newId = $this->serverRepository->insert($server);

        return ['server' => $this->serverRepository->findById($newId)];
    }

    public function updateServer(int $id, array $input): array
    {
        $existing = $this->serverRepository->findById($id);
        if ($existing === null) {
            return ['not_found' => true];
        }

        $errors = $this->validate($input);
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $server = $this->buildServer($input, $id);
        $this->serverRepository->update($server);

        return ['server' => $this->serverRepository->findById($id)];
    }

    public function deleteServer(int $id): bool
    {
        $existing = $this->serverRepository->findById($id);
        if ($existing === null) {
            return false;
        }

        $this->serverRepository->delete($id);

        return true;
    }

    private function validate(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'name is required.';
        }

        $connectionType = (string) ($input['connection_type'] ?? '');
        if (!in_array($connectionType, self::ALLOWED_CONNECTION_TYPES, true)) {
            $errors['connection_type'] = 'connection_type must be ssh, docker or http.';
        }

        if ($connectionType === 'ssh') {
            if (trim((string) ($input['ip_address'] ?? '')) === '') {
                $errors['ip_address'] = 'ip_address is required when connection_type is ssh.';
            }
            if (trim((string) ($input['ssh_user'] ?? '')) === '') {
                $errors['ssh_user'] = 'ssh_user is required when connection_type is ssh.';
            }
        }

        if ($connectionType === 'docker' && trim((string) ($input['docker_container_name'] ?? '')) === '') {
            $errors['docker_container_name'] = 'docker_container_name is required when connection_type is docker.';
        }

        if ($connectionType === 'http' && trim((string) ($input['url'] ?? '')) === '') {
            $errors['url'] = 'url is required when connection_type is http.';
        }

        return $errors;
    }

    private function buildServer(array $input, ?int $id = null): Server
    {
        $connectionType = (string) $input['connection_type'];

        return new Server(
            id: $id,
            name: trim((string) $input['name']),
            description: $this->nullableString($input['description'] ?? null),
            hostname: $this->nullableString($input['hostname'] ?? null),
            ipAddress: $connectionType === 'ssh' ? $this->nullableString($input['ip_address'] ?? null) : null,
            connectionType: $connectionType,
            sshUser: $connectionType === 'ssh' ? $this->nullableString($input['ssh_user'] ?? null) : null,
            sshPort: $connectionType === 'ssh' ? $this->nullableInt($input['ssh_port'] ?? null) : null,
            dockerContainerName: $connectionType === 'docker' ? $this->nullableString($input['docker_container_name'] ?? null) : null,
            url: $connectionType === 'http' ? $this->nullableString($input['url'] ?? null) : null,
            webServerType: $this->nullableString($input['web_server_type'] ?? null),
            isActive: (bool) ($input['is_active'] ?? true)
        );
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}

