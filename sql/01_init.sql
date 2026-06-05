CREATE DATABASE IF NOT EXISTS monitoring_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE monitoring_system;

CREATE TABLE IF NOT EXISTS servers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  hostname VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  connection_type ENUM('ssh', 'docker', 'http') NOT NULL,
  ssh_user VARCHAR(100) NULL,
  ssh_port SMALLINT UNSIGNED NULL DEFAULT 22,
  ssh_key_path VARCHAR(255) NULL,
  docker_container_name VARCHAR(128) NULL,
  url VARCHAR(2083) NULL,
  web_server_type VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  monitor_usage TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_servers_name (name),
  UNIQUE KEY uq_servers_container_name (docker_container_name),
  INDEX idx_servers_is_active (is_active),
  INDEX idx_servers_connection_type (connection_type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS server_checks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  server_id BIGINT UNSIGNED NOT NULL,
  is_online TINYINT(1) NOT NULL,
  web_process_running TINYINT(1) NULL,
  cpu_usage DECIMAL(5,2) NULL,
  memory_usage DECIMAL(5,2) NULL,
  http_status_code SMALLINT UNSIGNED NULL,
  response_time_ms INT UNSIGNED NULL,
  status VARCHAR(50) NOT NULL,
  error_message TEXT NULL,
  checked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_server_checks_server_id (server_id),
  INDEX idx_server_checks_checked_at (checked_at),
  CONSTRAINT fk_server_checks_server
    FOREIGN KEY (server_id)
    REFERENCES servers (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB;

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
) VALUES
  (
    'server_1',
    'Local nginx container for monitoring tests',
    'server_1',
    NULL,
    'docker',
    NULL,
    NULL,
    NULL,
    'server_1',
    'http://server_1',
    'nginx',
    1,
    1
  ),
  (
    'server_2',
    'Local nginx container for monitoring tests',
    'server_2',
    NULL,
    'docker',
    NULL,
    NULL,
    NULL,
    'server_2',
    'http://server_2',
    'nginx',
    1,
    1
  ),
  (
    'Server 3 SSH',
    'Local SSH-monitored nginx target',
    'server_3',
    'server_3',
    'ssh',
    'monitor',
    22,
    '/opt/monitoring-ssh/server3_20260603',
    NULL,
    'http://server_3',
    'nginx',
    1,
    1
  ),
  (
    'Server 4 HTTP',
    'Local HTTP-monitored nginx target',
    'server_4',
    'server_4',
    'http',
    'monitor',
    22,
    NULL,
    NULL,
    'http://server_4',
    'nginx',
    1,
    0
  ),
  (
    'Server 5 SSH',
    'Local SSH-monitored nginx target',
    'server_5',
    'server_5',
    'ssh',
    'monitor',
    22,
    '/opt/monitoring-ssh/server5_20260603',
    NULL,
    'http://server_5',
    'nginx',
    1,
    1
  ),
  (
    'Server 5 HTTP',
    'Local HTTP-monitored nginx target',
    'server_5',
    'server_5',
    'http',
    'monitor',
    22,
    NULL,
    NULL,
    'http://server_5',
    'nginx',
    1,
    0
  )
 ON DUPLICATE KEY UPDATE
  description = VALUES(description),
  hostname = VALUES(hostname),
  ip_address = VALUES(ip_address),
  connection_type = VALUES(connection_type),
  ssh_user = VALUES(ssh_user),
  ssh_port = VALUES(ssh_port),
  ssh_key_path = VALUES(ssh_key_path),
  docker_container_name = VALUES(docker_container_name),
  url = VALUES(url),
  web_server_type = VALUES(web_server_type),
  is_active = VALUES(is_active),
  monitor_usage = VALUES(monitor_usage),
  updated_at = CURRENT_TIMESTAMP;

