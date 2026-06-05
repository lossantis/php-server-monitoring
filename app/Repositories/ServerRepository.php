<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Server;
use PDO;

final class ServerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findAllWithLastCheck(): array
    {
        $sql = <<<'SQL'
            SELECT
                s.*,
                lc.status AS last_check_status,
                lc.checked_at AS last_checked_at,
                lc.is_online AS last_is_online
            FROM servers s
            LEFT JOIN (
                SELECT sc1.server_id, sc1.status, sc1.checked_at, sc1.is_online
                FROM server_checks sc1
                INNER JOIN (
                    SELECT server_id, MAX(checked_at) AS max_checked_at
                    FROM server_checks
                    GROUP BY server_id
                ) latest
                    ON latest.server_id = sc1.server_id
                    AND latest.max_checked_at = sc1.checked_at
            ) lc ON lc.server_id = s.id
            ORDER BY s.id ASC
        SQL;

        $statement = $this->pdo->prepare($sql);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM servers WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);

        $server = $statement->fetch();

        return $server ?: null;
    }

    public function insert(Server $server): int
    {
        $sql = <<<'SQL'
            INSERT INTO servers (
                name,
                description,
                hostname,
                ip_address,
                connection_type,
                ssh_user,
                ssh_port,
                ssh_key_path,
                docker_container_name,
                url,
                web_server_type,
                is_active,
                monitor_usage
            ) VALUES (
                :name,
                :description,
                :hostname,
                :ip_address,
                :connection_type,
                :ssh_user,
                :ssh_port,
                :ssh_key_path,
                :docker_container_name,
                :url,
                :web_server_type,
                :is_active,
                :monitor_usage
            )
        SQL;

        $statement = $this->pdo->prepare($sql);
        $statement->execute($this->serverParams($server));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(Server $server): void
    {
        $sql = <<<'SQL'
            UPDATE servers SET
                name = :name,
                description = :description,
                hostname = :hostname,
                ip_address = :ip_address,
                connection_type = :connection_type,
                ssh_user = :ssh_user,
                ssh_port = :ssh_port,
                ssh_key_path = :ssh_key_path,
                docker_container_name = :docker_container_name,
                url = :url,
                web_server_type = :web_server_type,
                is_active = :is_active,
                monitor_usage = :monitor_usage
            WHERE id = :id
        SQL;

        $params = $this->serverParams($server);
        $params['id'] = $server->id;

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM servers WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function findActive(): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM servers WHERE is_active = :is_active ORDER BY id ASC');
        $statement->execute(['is_active' => 1]);

        return $statement->fetchAll();
    }

    private function serverParams(Server $server): array
    {
        return [
            'name' => $server->name,
            'description' => $server->description,
            'hostname' => $server->hostname,
            'ip_address' => $server->ipAddress,
            'connection_type' => $server->connectionType,
            'ssh_user' => $server->sshUser,
            'ssh_port' => $server->sshPort,
            'ssh_key_path' => $server->sshKeyPath,
            'docker_container_name' => $server->dockerContainerName,
            'url' => $server->url,
            'web_server_type' => $server->webServerType,
            'is_active' => $server->isActive ? 1 : 0,
            'monitor_usage' => $server->monitorUsage ? 1 : 0,
        ];
    }
}


