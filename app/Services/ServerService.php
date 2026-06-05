<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Server;
use App\Repositories\ServerRepository;
use Throwable;

final class ServerService
{
    private const ALLOWED_CONNECTION_TYPES = ['ssh', 'docker', 'http'];
    private const DEFAULT_SSH_KEYS_DIR = '/opt/monitoring-ssh';

    private const PRIVATE_KEY_HEADERS = [
        '-----BEGIN OPENSSH PRIVATE KEY-----' => '-----END OPENSSH PRIVATE KEY-----',
        '-----BEGIN RSA PRIVATE KEY-----' => '-----END RSA PRIVATE KEY-----',
        '-----BEGIN EC PRIVATE KEY-----' => '-----END EC PRIVATE KEY-----',
        '-----BEGIN DSA PRIVATE KEY-----' => '-----END DSA PRIVATE KEY-----',
    ];

    public function __construct(private readonly ServerRepository $serverRepository)
    {
    }

    public function listServers(): array
    {
        return array_map(fn (array $server): array => $this->normalizeServerRow($server), $this->serverRepository->findAllWithLastCheck());
    }

    public function getServer(int $id): ?array
    {
        $server = $this->serverRepository->findById($id);

        return $server === null ? null : $this->normalizeServerRow($server);
    }

    public function createServer(array $input): array
    {
        $errors = $this->validate($input);
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $generatedPublicKey = null;
        $newSshKeyPath = null;
        $connectionType = (string) ($input['connection_type'] ?? '');

        if ($connectionType === 'ssh') {
            $privateKey = trim((string) ($input['ssh_private_key'] ?? ''));
            if ($privateKey === '') {
                return ['errors' => ['ssh_private_key' => 'ssh_private_key is required when creating an SSH server.']];
            }

            $result = $this->createSshKeyPair($privateKey, (string) ($input['name'] ?? ''));
            if (isset($result['error'])) {
                return ['errors' => ['ssh_private_key' => $result['error']]];
            }

            $newSshKeyPath = $result['ssh_key_path'];
            $generatedPublicKey = $result['public_key'];
            $input['ssh_key_path'] = $newSshKeyPath;
        }

        unset($input['ssh_private_key']);

        try {
            $server = $this->buildServer($input);
            $newId = $this->serverRepository->insert($server);
        } catch (Throwable $exception) {
            if ($newSshKeyPath !== null) {
                $this->deleteManagedKeyPair($newSshKeyPath);
            }

            throw $exception;
        }

        $server = $this->serverRepository->findById($newId);

        return [
            'server' => $server === null ? null : $this->normalizeServerRow($server),
            'generated_public_key' => $generatedPublicKey,
        ];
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

        $oldSshKeyPath = $existing['ssh_key_path'] ?? null;
        $newSshKeyPath = null;
        $generatedPublicKey = null;
        $connectionType = (string) ($input['connection_type'] ?? '');

        if ($connectionType === 'ssh') {
            $privateKey = trim((string) ($input['ssh_private_key'] ?? ''));

            if ($privateKey !== '') {
                $result = $this->createSshKeyPair($privateKey, (string) ($input['name'] ?? ''));
                if (isset($result['error'])) {
                    return ['errors' => ['ssh_private_key' => $result['error']]];
                }

                $newSshKeyPath = $result['ssh_key_path'];
                $generatedPublicKey = $result['public_key'];
                $input['ssh_key_path'] = $newSshKeyPath;
            } else {
                $input['ssh_key_path'] = $this->nullableString($oldSshKeyPath);
            }
        } else {
            $input['ssh_key_path'] = null;
        }

        unset($input['ssh_private_key']);

        try {
            $server = $this->buildServer($input, $id);
            $this->serverRepository->update($server);
        } catch (Throwable $exception) {
            if ($newSshKeyPath !== null) {
                $this->deleteManagedKeyPair($newSshKeyPath);
            }

            throw $exception;
        }

        if ($connectionType !== 'ssh') {
            $this->deleteManagedKeyPair($this->nullableString($oldSshKeyPath));
        } elseif ($newSshKeyPath !== null && $oldSshKeyPath !== $newSshKeyPath) {
            $this->deleteManagedKeyPair($this->nullableString($oldSshKeyPath));
        }

        $server = $this->serverRepository->findById($id);

        return [
            'server' => $server === null ? null : $this->normalizeServerRow($server),
            'generated_public_key' => $generatedPublicKey,
        ];
    }

    public function deleteServer(int $id): bool
    {
        $existing = $this->serverRepository->findById($id);
        if ($existing === null) {
            return false;
        }

        $this->serverRepository->delete($id);
        $this->deleteManagedKeyPair($this->nullableString($existing['ssh_key_path'] ?? null));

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
            sshKeyPath: $connectionType === 'ssh' ? $this->nullableString($input['ssh_key_path'] ?? null) : null,
            dockerContainerName: $connectionType === 'docker' ? $this->nullableString($input['docker_container_name'] ?? null) : null,
            url: $connectionType === 'http' ? $this->nullableString($input['url'] ?? null) : null,
            webServerType: $this->nullableString($input['web_server_type'] ?? null),
            isActive: (bool) ($input['is_active'] ?? true),
            monitorUsage: $this->isEnabledFlag($input['monitor_usage'] ?? 0)
        );
    }

    private function isEnabledFlag(mixed $value): bool
    {
        return (int) $value === 1;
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

    private function normalizeServerRow(array $server): array
    {
        if (array_key_exists('is_active', $server)) {
            $server['is_active'] = (int) $server['is_active'] === 1 ? 1 : 0;
        }

        if (array_key_exists('monitor_usage', $server)) {
            $server['monitor_usage'] = (int) $server['monitor_usage'] === 1 ? 1 : 0;
        }

        if (array_key_exists('ssh_key_path', $server)) {
            $server['ssh_key_configured'] = $this->nullableString($server['ssh_key_path']) !== null;
        }

        return $server;
    }

    private function createSshKeyPair(string $privateKeyContent, string $serverName): array
    {
        $validationError = $this->validatePrivateKey($privateKeyContent);
        if ($validationError !== null) {
            return ['error' => $validationError];
        }

        $normalizedKey = $this->normalizeLineEndings($privateKeyContent);

        $keysDir = $this->sshKeysDir();
        if (!is_dir($keysDir) || !is_writable($keysDir)) {
            return ['error' => 'SSH keys directory is not writable.'];
        }

        $baseFilename = $this->generateSshKeyFilename($serverName);
        $privateKeyPath = $keysDir . '/' . $baseFilename;
        $publicKeyPath = $privateKeyPath . '.pub';

        if (file_put_contents($privateKeyPath, $normalizedKey) === false) {
            return ['error' => 'Could not save SSH private key file.'];
        }

        if (!chmod($privateKeyPath, 0600)) {
            @unlink($privateKeyPath);
            return ['error' => 'Could not set SSH private key permissions.'];
        }

        $command = sprintf(
            'ssh-keygen -y -f %s > %s 2>&1',
            escapeshellarg($privateKeyPath),
            escapeshellarg($publicKeyPath)
        );

        $commandOutput = [];
        $exitCode = 1;
        exec($command, $commandOutput, $exitCode);

        if ($exitCode !== 0) {
            @unlink($privateKeyPath);
            @unlink($publicKeyPath);
            return ['error' => 'Could not generate SSH public key from the provided private key.'];
        }

        if (!chmod($publicKeyPath, 0644)) {
            @unlink($privateKeyPath);
            @unlink($publicKeyPath);
            return ['error' => 'Could not set SSH public key permissions.'];
        }

        $publicKeyContent = @file_get_contents($publicKeyPath);

        return [
            'ssh_key_path' => $privateKeyPath,
            'public_key' => $publicKeyContent === false ? null : trim($publicKeyContent),
        ];
    }

    private function validatePrivateKey(string $content): ?string
    {
        $trimmed = trim($this->normalizeLineEndings($content));

        if ($trimmed === '') {
            return 'SSH private key cannot be empty.';
        }

        $lines = array_values(array_filter(array_map('trim', explode("\n", $trimmed)), static fn (string $line): bool => $line !== ''));
        if ($lines === []) {
            return 'SSH private key cannot be empty.';
        }

        $beginLine = $lines[0];
        $endLine = $lines[count($lines) - 1];

        if (!array_key_exists($beginLine, self::PRIVATE_KEY_HEADERS)) {
            return 'SSH private key must start with a supported BEGIN header.';
        }

        if ($endLine !== self::PRIVATE_KEY_HEADERS[$beginLine]) {
            return 'SSH private key must include a matching END header.';
        }

        return null;
    }

    private function normalizeLineEndings(string $content): string
    {
        $content = str_replace("\r\n", "\n", $content);
        $content = str_replace("\r", "\n", $content);

        return rtrim($content) . "\n";
    }

    private function generateSshKeyFilename(string $serverName): string
    {
        $sanitized = strtolower(trim($serverName));
        $sanitized = preg_replace('/[^a-z0-9]+/', '_', $sanitized) ?? '';
        $sanitized = preg_replace('/_+/', '_', $sanitized) ?? '';
        $sanitized = trim($sanitized, '_');

        if ($sanitized === '') {
            $sanitized = 'server';
        }

        return $sanitized . '_' . date('Ymd_His');
    }

    private function sshKeysDir(): string
    {
        $configured = trim((string) getenv('SSH_KEYS_DIR'));

        return $configured !== '' ? rtrim($configured, '/') : self::DEFAULT_SSH_KEYS_DIR;
    }

    private function deleteManagedKeyPair(?string $privateKeyPath): void
    {
        if ($privateKeyPath === null || !$this->isManagedSshPath($privateKeyPath)) {
            return;
        }

        if (is_file($privateKeyPath)) {
            @unlink($privateKeyPath);
        }

        $publicKeyPath = $privateKeyPath . '.pub';
        if (is_file($publicKeyPath)) {
            @unlink($publicKeyPath);
        }
    }

    private function isManagedSshPath(string $path): bool
    {
        $baseDir = $this->sshKeysDir();
        $prefix = $baseDir . '/';

        if (!str_starts_with($path, $prefix)) {
            return false;
        }

        $relative = substr($path, strlen($prefix));

        if ($relative === '' || str_contains($relative, '/') || str_contains($relative, '..')) {
            return false;
        }

        return true;
    }
}

