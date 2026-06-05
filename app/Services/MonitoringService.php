<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ServerCheck;
use App\Repositories\ServerCheckRepository;
use App\Repositories\ServerRepository;
use Throwable;

final class MonitoringService
{
    private const STATUS_RUNNING = 'running';
    private const STATUS_STOPPED = 'stopped';
    private const STATUS_NOT_FOUND = 'not_found';
    private const STATUS_UNREACHABLE = 'unreachable';
    private const STATUS_ERROR = 'error';

    public function __construct(
        private readonly ServerRepository $serverRepository,
        private readonly ServerCheckRepository $serverCheckRepository
    ) {
    }

    public function run(): array
    {
        $servers = $this->serverRepository->findActive();
        $summary = [
            'total_checked' => 0,
            'success_count' => 0,
            'error_count' => 0,
        ];

        foreach ($servers as $server) {
            $summary['total_checked']++;

            try {
                $check = $this->monitorServer($server);
                $this->serverCheckRepository->save($check);

                if ($check->status === self::STATUS_ERROR) {
                    $summary['error_count']++;
                    continue;
                }

                $summary['success_count']++;
            } catch (Throwable $exception) {
                $serverId = (int) ($server['id'] ?? 0);
                if ($serverId > 0) {
                    $this->safeSave($this->buildErrorCheck($serverId, $exception->getMessage()));
                }
                $summary['error_count']++;
            }
        }

        return $summary;
    }

    private function monitorServer(array $server): ServerCheck
    {
        $serverId = (int) ($server['id'] ?? 0);
        $connectionType = (string) ($server['connection_type'] ?? '');
        $monitorUsage = $this->isUsageMonitoringEnabled($server);

        if ($serverId <= 0) {
            throw new \RuntimeException('Invalid server id.');
        }

        return match ($connectionType) {
            'http' => $this->monitorHttpServer($serverId, $server),
            'docker' => $this->monitorDockerServer($serverId, $server, $monitorUsage),
            'ssh' => $this->monitorSshServer($serverId, $server, $monitorUsage),
            default => $this->buildErrorCheck($serverId, 'Unsupported connection type: ' . $connectionType),
        };
    }

    private function monitorHttpServer(int $serverId, array $server): ServerCheck
    {
        $url = trim((string) ($server['url'] ?? ''));
        if ($url === '') {
            return $this->buildErrorCheck($serverId, 'Missing URL for HTTP monitoring.');
        }

        $exitCode = 1;
        $output = $this->runCommand(
            sprintf(
                'curl -sS -o /dev/null -w %s --max-time 10 --connect-timeout 5 %s 2>&1',
                escapeshellarg('%{http_code}|%{time_total}'),
                escapeshellarg($url)
            ),
            $exitCode
        );

        if ($exitCode !== 0) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_UNREACHABLE,
                errorMessage: $this->fallbackMessage($output, 'HTTP target is unreachable.')
            );
        }

        [$httpCodeRaw, $timeRaw] = array_pad(explode('|', $output, 2), 2, null);
        $httpCode = is_numeric($httpCodeRaw) ? (int) $httpCodeRaw : 0;
        $timeTotal = is_numeric((string) $timeRaw) ? (float) $timeRaw : null;
        $responseTimeMs = $timeTotal === null ? null : (int) round($timeTotal * 1000);

        if ($httpCode === 404) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: $httpCode,
                responseTimeMs: $responseTimeMs,
                status: self::STATUS_NOT_FOUND,
                errorMessage: null
            );
        }

        if ($httpCode >= 200 && $httpCode < 400) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: true,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: $httpCode,
                responseTimeMs: $responseTimeMs,
                status: self::STATUS_RUNNING,
                errorMessage: null
            );
        }

        if ($httpCode === 0) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: $responseTimeMs,
                status: self::STATUS_UNREACHABLE,
                errorMessage: 'HTTP target is unreachable.'
            );
        }

        return new ServerCheck(
            id: null,
            serverId: $serverId,
            isOnline: false,
            webProcessRunning: null,
            cpuUsage: null,
            memoryUsage: null,
            httpStatusCode: $httpCode,
            responseTimeMs: $responseTimeMs,
            status: self::STATUS_STOPPED,
            errorMessage: null
        );
    }

    private function monitorDockerServer(int $serverId, array $server, bool $monitorUsage): ServerCheck
    {
        $containerName = trim((string) ($server['docker_container_name'] ?? ''));
        if ($containerName === '') {
            return $this->buildErrorCheck($serverId, 'Missing docker_container_name for Docker monitoring.');
        }

        $inspectExitCode = 1;
        $inspectOutput = $this->runCommand(
            sprintf(
                'docker inspect --type container %s --format %s 2>&1',
                escapeshellarg($containerName),
                escapeshellarg('{{.State.Running}}')
            ),
            $inspectExitCode
        );

        if ($inspectExitCode !== 0) {
            $inspectMessage = $this->fallbackMessage($inspectOutput, 'Container not found.');

            if ($this->isDockerContainerMissingMessage($inspectMessage)) {
                return new ServerCheck(
                    id: null,
                    serverId: $serverId,
                    isOnline: false,
                    webProcessRunning: null,
                    cpuUsage: null,
                    memoryUsage: null,
                    httpStatusCode: null,
                    responseTimeMs: null,
                    status: self::STATUS_NOT_FOUND,
                    errorMessage: $inspectMessage
                );
            }

            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_ERROR,
                errorMessage: $inspectMessage
            );
        }

        if (strtolower(trim($inspectOutput)) !== 'true') {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: false,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_STOPPED,
                errorMessage: null
            );
        }

        $processExitCode = 1;
        $this->runCommand(
            sprintf(
                'docker exec %s sh -c %s 2>&1',
                escapeshellarg($containerName),
                escapeshellarg("pgrep -f '(^|/)(nginx|apache2|httpd)([[:space:]:]|$)' >/dev/null")
            ),
            $processExitCode
        );

        if ($processExitCode !== 0 && $processExitCode !== 1) {
            return $this->buildErrorCheck($serverId, 'Could not inspect web process inside container.', true);
        }

        $webProcessRunning = $processExitCode === 0;

        if (!$monitorUsage) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: true,
                webProcessRunning: $webProcessRunning,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: $webProcessRunning ? self::STATUS_RUNNING : self::STATUS_STOPPED,
                errorMessage: null
            );
        }

        $statsExitCode = 1;
        $statsOutput = $this->runCommand(
            sprintf(
                'docker stats --no-stream --format %s %s 2>&1',
                escapeshellarg('{{.CPUPerc}}|{{.MemPerc}}'),
                escapeshellarg($containerName)
            ),
            $statsExitCode
        );

        if ($statsExitCode !== 0) {
            return $this->buildErrorCheck($serverId, $this->fallbackMessage($statsOutput, 'Could not read docker stats.'), true);
        }

        [$cpuRaw, $memoryRaw] = array_pad(explode('|', $statsOutput, 2), 2, null);
        $cpuUsage = $this->parsePercent($cpuRaw);
        $memoryUsage = $this->parsePercent($memoryRaw);

        if ($cpuUsage === null || $memoryUsage === null) {
            return $this->buildErrorCheck($serverId, 'Could not parse docker CPU or memory usage.', true);
        }

        return new ServerCheck(
            id: null,
            serverId: $serverId,
            isOnline: true,
            webProcessRunning: $webProcessRunning,
            cpuUsage: $cpuUsage,
            memoryUsage: $memoryUsage,
            httpStatusCode: null,
            responseTimeMs: null,
            status: $webProcessRunning ? self::STATUS_RUNNING : self::STATUS_STOPPED,
            errorMessage: null
        );
    }

    private function monitorSshServer(int $serverId, array $server, bool $monitorUsage): ServerCheck
    {
        $host = trim((string) ($server['ip_address'] ?? $server['hostname'] ?? ''));
        if ($host === '') {
            return $this->buildErrorCheck($serverId, 'Missing ip_address or hostname for SSH monitoring.');
        }

        $pingExitCode = 1;
        $pingOutput = $this->runCommand(
            sprintf('ping -c 1 -W 2 %s 2>&1', escapeshellarg($host)),
            $pingExitCode
        );

        if ($pingExitCode !== 0) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_UNREACHABLE,
                errorMessage: $this->fallbackMessage($pingOutput, 'Host is unreachable via ping.')
            );
        }

        // Validate key availability before running remote commands.
        try {
            $sshIdentityOption = $this->sshIdentityOption($server);
        } catch (\RuntimeException $e) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: false,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_ERROR,
                errorMessage: $e->getMessage()
            );
        }

        $sshTarget = $this->buildSshTarget($server, $host);
        $sshPort = (int) ($server['ssh_port'] ?? 22);
        if ($sshPort <= 0) {
            $sshPort = 22;
        }

        $webProcessExitCode = 1;
        $webProcessOutput = $this->runCommand(
            $this->sshCommand(
                $sshTarget,
                $sshPort,
                "pgrep -f '(^|/)(nginx|apache2|httpd)([[:space:]:]|$)' >/dev/null",
                $sshIdentityOption
            ),
            $webProcessExitCode
        );

        if ($webProcessExitCode === 255) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_ERROR,
                errorMessage: 'SSH connection failed. Check host, port, user, private key, and authorized_keys.'
            );
        }

        if ($webProcessExitCode !== 0 && $webProcessExitCode !== 1) {
            return $this->buildErrorCheck($serverId, 'Unexpected SSH response while checking web process.', true);
        }

        $webProcessRunning = $webProcessExitCode === 0;

        if (!$monitorUsage) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: true,
                webProcessRunning: $webProcessRunning,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: $webProcessRunning ? self::STATUS_RUNNING : self::STATUS_STOPPED,
                errorMessage: null
            );
        }

        $cpuExitCode = 1;
        $cpuOutput = $this->runCommand(
            $this->sshCommand($sshTarget, $sshPort, 'LC_ALL=C top -bn1 | grep -m 1 -E "Cpu\\(s\\)|%Cpu"', $sshIdentityOption),
            $cpuExitCode
        );

        if ($cpuExitCode === 255) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_ERROR,
                errorMessage: 'SSH connection failed. Check host, port, user, private key, and authorized_keys.'
            );
        }

        $memoryExitCode = 1;
        $memoryOutput = $this->runCommand(
            $this->sshCommand($sshTarget, $sshPort, 'free -m | awk \'/Mem:/ {print $3 "|" $2}\'', $sshIdentityOption),
            $memoryExitCode
        );

        if ($memoryExitCode === 255) {
            return new ServerCheck(
                id: null,
                serverId: $serverId,
                isOnline: false,
                webProcessRunning: null,
                cpuUsage: null,
                memoryUsage: null,
                httpStatusCode: null,
                responseTimeMs: null,
                status: self::STATUS_ERROR,
                errorMessage: 'SSH connection failed. Check host, port, user, private key, and authorized_keys.'
            );
        }

        $cpuUsage = $this->cpuUsageFromTopOutput($cpuOutput);
        $memoryUsage = $this->memoryUsageFromFreeOutput($memoryOutput);

        if ($cpuExitCode !== 0 || $memoryExitCode !== 0 || $cpuUsage === null || $memoryUsage === null) {
            return $this->buildErrorCheck($serverId, 'Could not parse SSH CPU or memory usage.', true);
        }

        return new ServerCheck(
            id: null,
            serverId: $serverId,
            isOnline: true,
            webProcessRunning: $webProcessRunning,
            cpuUsage: $cpuUsage,
            memoryUsage: $memoryUsage,
            httpStatusCode: null,
            responseTimeMs: null,
            status: $webProcessRunning ? self::STATUS_RUNNING : self::STATUS_STOPPED,
            errorMessage: null
        );
    }

    private function buildSshTarget(array $server, string $host): string
    {
        $sshUser = trim((string) ($server['ssh_user'] ?? ''));

        return $sshUser === '' ? $host : sprintf('%s@%s', $sshUser, $host);
    }

    private function isUsageMonitoringEnabled(array $server): bool
    {
        return (int) ($server['monitor_usage'] ?? 0) === 1;
    }

    private function sshCommand(string $target, int $port, string $remoteCommand, string $identityOption = ''): string
    {
        return sprintf(
            'ssh -o BatchMode=yes -o ConnectTimeout=5 -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o LogLevel=ERROR%s -p %d %s %s 2>&1',
            $identityOption,
            $port,
            escapeshellarg($target),
            escapeshellarg($remoteCommand)
        );
    }

    private function sshIdentityOption(array $server): string
    {
        $configuredPath = (string) ($server['ssh_key_path'] ?? '');

        if ($configuredPath === '') {
            throw new \RuntimeException('SSH private key is not configured for this server.');
        }

        if (!file_exists($configuredPath)) {
            throw new \RuntimeException('SSH private key file was not found.');
        }

        if (!is_readable($configuredPath)) {
            throw new \RuntimeException('SSH private key file is not readable.');
        }

        $identityPath = '/tmp/monitoring_' . md5($configuredPath) . '_key';

        if (!file_exists($identityPath) && !@copy($configuredPath, $identityPath)) {
            throw new \RuntimeException('SSH private key file is not readable.');
        }

        if (!@chmod($identityPath, 0600)) {
            throw new \RuntimeException('SSH private key file is not readable.');
        }

        return ' -i ' . escapeshellarg($identityPath);
    }

    private function cpuUsageFromTopOutput(string $output): ?float
    {
        if (preg_match('/([0-9]+(?:[.,][0-9]+)?)\s*id\b/i', $output, $matches) !== 1) {
            return null;
        }

        $idle = (float) str_replace(',', '.', $matches[1]);
        $usage = max(0, min(100, 100 - $idle));

        return round($usage, 2);
    }

    private function memoryUsageFromFreeOutput(string $output): ?float
    {
        [$usedRaw, $totalRaw] = array_pad(explode('|', trim($output), 2), 2, null);
        if (!is_numeric((string) $usedRaw) || !is_numeric((string) $totalRaw)) {
            return null;
        }

        $used = (float) $usedRaw;
        $total = (float) $totalRaw;

        if ($total <= 0) {
            return null;
        }

        return round(($used / $total) * 100, 2);
    }

    private function parsePercent(?string $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        $normalized = trim(str_replace(['%', ','], ['', '.'], $raw));
        if ($normalized === '' || !is_numeric($normalized)) {
            return null;
        }

        return round((float) $normalized, 2);
    }

    private function isDockerContainerMissingMessage(string $message): bool
    {
        $normalized = strtolower($message);

        return str_contains($normalized, 'no such container')
            || str_contains($normalized, 'no such object')
            || str_contains($normalized, 'not found');
    }

    private function buildErrorCheck(int $serverId, string $message, bool $isOnline = false): ServerCheck
    {
        return new ServerCheck(
            id: null,
            serverId: $serverId,
            isOnline: $isOnline,
            webProcessRunning: null,
            cpuUsage: null,
            memoryUsage: null,
            httpStatusCode: null,
            responseTimeMs: null,
            status: self::STATUS_ERROR,
            errorMessage: $message
        );
    }

    private function safeSave(ServerCheck $check): void
    {
        try {
            $this->serverCheckRepository->save($check);
        } catch (Throwable) {
            // Ignore save failures so one broken insert does not stop the monitoring batch.
        }
    }

    private function runCommand(string $command, ?int &$exitCode = null): string
    {
        if (!function_exists('exec')) {
            $exitCode = 1;
            return 'exec is not available in this PHP environment.';
        }

        $output = [];
        $resultCode = 1;
        exec($command, $output, $resultCode);

        $exitCode = $resultCode;

        return trim(implode("\n", $output));
    }

    private function fallbackMessage(string $output, string $fallback): string
    {
        $trimmed = trim($output);

        return $trimmed === '' ? $fallback : $trimmed;
    }
}

