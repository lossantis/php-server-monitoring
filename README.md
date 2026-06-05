# 🚦 Server Monitoring Dashboard & REST API

> A lightweight **PHP 8.4 monitoring platform** built without a framework to manage servers, trigger health checks, and review monitoring history.

## 📌 Summary

`Server monitoring` is a portfolio-ready backend project that shows I can build a complete product with:

- 🧱 **Clean layered architecture** in plain PHP
- 🔌 **REST API design** with CRUD + monitoring actions
- 🐳 **Dockerized local environment**
- 🗄️ **MySQL persistence** for servers and check history
- 🖥️ **Simple frontend dashboard** for operators
- 📡 **Real monitoring workflows** for Docker, HTTP, and SSH targets

If you want a quick read: this project demonstrates **backend fundamentals, system thinking, API design, infrastructure awareness, and pragmatic product delivery**.

---

## ✨ What the project does

System monitoring lets a user:

- ➕ create monitored servers
- ✏️ edit or delete existing servers
- 📋 list all servers with their latest status
- ▶️ trigger a monitoring run on demand
- 📜 inspect historical check results per server
- 🎯 monitor different target types:
  - 🐳 `docker`
  - 🌐 `http`
  - 🔐 `ssh`

The monitoring engine records useful operational signals such as:

- 🟢 server availability
- 🔎 web server process status
- 🌐 HTTP status code
- ⏱️ response time
- 📈 CPU usage
- 🧠 memory usage
- ⚠️ error message
- 🕒 check timestamp

Server inclusion and usage-metrics collection are configured independently:

- ✅ `is_active` defines whether the server is included in the monitoring process.
- 📈 `monitor_usage` defines whether CPU and memory usage should be collected for that server.

This supports the requirement that all active servers are checked for availability, while only selected servers collect CPU/memory metrics.

---

## 💡 Why this is interesting technically

This is not just a CRUD app.

It combines:

- 🌐 **network checks** with `curl`, `ping`, and `ssh`
- 🐳 **container introspection** with `docker inspect`, `docker stats`, and `docker exec`
- 🧩 **service/repository separation**
- 🛣️ **manual routing and dependency wiring** in native PHP
- 🗄️ **historical monitoring storage** in MySQL
- 🖥️ **small frontend UI** that consumes the same API

---

## 🧰 Tech stack

| Layer | Tools |
| --- | --- |
| 🐘 Language | PHP 8.4 |
| 🌐 Web server | Apache |
| 🗄️ Database | MySQL 8.4 |
| 🐳 Dev environment | Docker Compose |
| 🖥️ Frontend | HTML, CSS, JavaScript, jQuery |
| 🔌 API style | REST |
| 📡 Monitoring methods | Docker CLI, HTTP requests, SSH commands |

---

## 🗄️ Database model / ER model

The database has two main entities:

1. 🖥️ `servers`: stores the monitored server configuration.
2. 📊 `server_checks`: stores each monitoring execution result.

Relationship:

- One server can have many monitoring checks.
- Each monitoring check belongs to one server.
- When a server is deleted, its checks are deleted as well through `ON DELETE CASCADE`.

```mermaid
erDiagram
    servers ||--o{ server_checks : has

    servers {
        BIGINT id PK
        VARCHAR name
        TEXT description
        VARCHAR hostname
        VARCHAR ip_address
        ENUM connection_type
        VARCHAR ssh_user
        SMALLINT ssh_port
        VARCHAR ssh_key_path
        VARCHAR docker_container_name
        VARCHAR url
        VARCHAR web_server_type
        TINYINT is_active
        TINYINT monitor_usage
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    server_checks {
        BIGINT id PK
        BIGINT server_id FK
        TINYINT is_online
        TINYINT web_process_running
        DECIMAL cpu_usage
        DECIMAL memory_usage
        SMALLINT http_status_code
        INT response_time_ms
        VARCHAR status
        TEXT error_message
        TIMESTAMP checked_at
    }
```

### 🧾 Table: `servers`

| Column | Purpose |
| --- | --- |
| `id` | Primary key |
| `name` | Human-readable server name |
| `description` | Optional server description |
| `hostname` | Internal hostname used in Docker/network checks |
| `ip_address` | IP address or network target used mainly for SSH checks |
| `connection_type` | Monitoring strategy: `ssh`, `docker`, or `http` |
| `ssh_user` | SSH username when the server is monitored over SSH |
| `ssh_port` | SSH port when the server is monitored over SSH |
| `ssh_key_path` | Per-server SSH private key path inside the container (e.g., `/opt/monitoring-ssh/external_server_a`). Each SSH server must have its own configured key path. There is no default SSH key fallback. |
| `docker_container_name` | Docker container name when monitored through Docker |
| `url` | HTTP endpoint used for availability checks |
| `web_server_type` | Expected web server process, for example `nginx`, `apache2`, or `httpd` |
| `is_active` | Defines whether the server is included in monitoring runs |
| `monitor_usage` | Defines whether CPU and memory usage should be collected |
| `created_at` | Creation timestamp |
| `updated_at` | Last update timestamp |

### 📊 Table: `server_checks`

| Column | Purpose |
| --- | --- |
| `id` | Primary key |
| `server_id` | Foreign key referencing `servers.id` |
| `is_online` | Indicates if the server was reachable/running |
| `web_process_running` | Indicates if the expected web server process was detected |
| `cpu_usage` | CPU usage percentage, when usage monitoring is enabled |
| `memory_usage` | Memory usage percentage, when usage monitoring is enabled |
| `http_status_code` | HTTP response status code, when applicable |
| `response_time_ms` | HTTP response time in milliseconds, when applicable |
| `status` | Normalized monitoring status such as `running`, `stopped`, `not_found`, `unreachable`, or `error` |
| `error_message` | Error details when a check fails |
| `checked_at` | Timestamp of the monitoring check |

---

## 🏗️ Architecture at a glance

```mermaid
flowchart LR
    UI[🖥️ Frontend Dashboard] --> API[🔌 API Router]
    API --> CTRL[🎮 Controllers]
    CTRL --> SVC[⚙️ Services]
    SVC --> REPO[🗂️ Repositories]
    REPO --> DB[(🗄️ MySQL)]
    SVC --> MON[📡 Monitoring Commands]
    MON --> DOCKER[🐳 Docker targets]
    MON --> HTTP[🌐 HTTP targets]
    MON --> SSH[🔐 SSH targets]
```

The application follows a simple layered structure:

- 🖥️ The frontend dashboard consumes the REST API.
- 🎮 Controllers handle HTTP requests and responses.
- ⚙️ Services contain business and monitoring logic.
- 🗂️ Repositories isolate database access.
- 🗄️ MySQL stores server configuration and monitoring history.
- 📡 Monitoring commands interact with Docker, HTTP endpoints, and SSH-accessible machines.

---

## ✅ How requirements are met

This section maps the project implementation to the requested assignment requirements.

### 🚀 PART 1: Web Development & Automation

### 🗄️ 1a) Construct the DB model and draft an ER model

The project implements a MySQL database model with two core tables:

- 🖥️ `servers`
- 📊 `server_checks`

The `servers` table stores all required information about the monitored machines, including:

- server name and description
- hostname and IP address
- connection type: `ssh`, `docker`, or `http`
- SSH configuration, when applicable
- Docker container name, when applicable
- HTTP URL, when applicable
- expected web server type
- active/inactive flag
- CPU and memory monitoring flag

The `server_checks` table stores historical monitoring results, including:

- server availability
- web process status
- CPU usage
- memory usage
- HTTP status code
- response time
- normalized status
- error message
- check timestamp

This supports the required monitoring scenario because server configuration and monitoring history are separated.

A server can have many checks over time, which allows the frontend to show both the latest status and historical results.

### 🖥️ 1b) Implement a frontend for server information with read and write operations

The project includes a frontend dashboard under `public/` built with:

- 🐘 PHP
- 🧱 HTML
- 🎨 CSS
- ⚙️ JavaScript
- 📦 jQuery

The dashboard supports:

- 📋 listing registered servers
- ➕ creating new servers
- ✏️ editing existing servers
- 🗑️ deleting servers
- 🟢 viewing the latest monitoring status
- 📜 viewing check history for each server
- ▶️ manually triggering a monitoring run

The frontend communicates with the backend through REST API endpoints.

Main API operations:

| Method | Route | Purpose |
| --- | --- | --- |
| `GET` | `/api/servers` | List all servers with latest status metadata |
| `GET` | `/api/servers/{id}` | Get one server |
| `POST` | `/api/servers` | Create a server |
| `PUT` | `/api/servers/{id}` | Update a server |
| `DELETE` | `/api/servers/{id}` | Delete a server |
| `GET` | `/api/servers/{id}/checks` | Get monitoring history for one server |
| `POST` | `/api/monitoring/run` | Execute a monitoring batch |

Data operations are handled through controllers, services, and repositories:

- 🎮 Controllers receive API requests.
- ⚙️ Services apply business rules and monitoring logic.
- 🗂️ Repositories read and write data in MySQL.
- 🖥️ The frontend updates the UI based on API responses.

### ⚙️ 1c) Implement the server monitoring process

The monitoring process retrieves active servers, checks their status, collects optional usage information, and stores the results in the database.

#### 🟢 i. Check if each server is up and running

The system supports different strategies depending on the server connection type:

- 🐳 `docker`: checks if the configured Docker container exists and is running.
- 🌐 `http`: sends an HTTP request to the configured URL and checks the response status.
- 🔐 `ssh`: checks if the machine is reachable and executes remote commands through SSH.

#### 📋 ii. Get the list of servers to be monitored

The monitoring service retrieves active servers from the `servers` table.

Only servers where `is_active = 1` are included in the monitoring run.

#### 🔎 iii. Check if web server process is running

For Docker and SSH targets, the system checks if a web server process is running by looking for common web server processes such as:

- `nginx`
- `apache2`
- `httpd`

For HTTP-only targets, the system validates endpoint availability through the HTTP response.

HTTP-only monitoring cannot directly inspect machine processes because it does not have shell access to the target server. For that reason, process-level checks require either SSH or Docker access.

#### 📈 iv. Check CPU and memory usage

CPU and memory usage are collected only for servers where `monitor_usage = 1`.

This matches the requirement that all servers must be checked for availability, but only some of them need usage monitoring.

For Docker targets, usage data can be collected through Docker commands such as:

```bash
docker stats
```

For SSH targets, usage data can be collected using system commands such as:

```bash
top
free -m
```

HTTP-only targets do not expose CPU and memory usage directly.

To collect usage metrics from a remote machine, the system needs SSH access, Docker access, or an installed agent.

#### 💾 Storing monitoring results

Each monitoring execution creates a record in `server_checks` with:

- 🖥️ the monitored server ID
- 🟢 online/offline result
- 🔎 web process status
- 📈 CPU usage, when applicable
- 🧠 memory usage, when applicable
- 🌐 HTTP status code, when applicable
- ⏱️ response time, when applicable
- ✅ final normalized status
- ⚠️ error message, when applicable
- 🕒 check timestamp

This design keeps the `servers` table focused on configuration and the `server_checks` table focused on monitoring history.

#### 🧠 Why this architecture was chosen

The project uses a layered architecture because it keeps responsibilities separated and easy to maintain:

- 🖥️ the frontend is responsible for user interaction
- 🔌 the API router exposes backend operations
- 🎮 controllers translate HTTP requests into application actions
- ⚙️ services contain monitoring and business rules
- 🗂️ repositories isolate SQL/database operations
- 🗄️ MySQL persists configuration and historical monitoring data

This makes the application easier to test, extend, and reason about.

For example, adding a new monitoring strategy in the future, such as an agent-based monitor, would mainly affect the monitoring service and not the frontend or database access layer.

#### 💡 Additional relevant information to monitor

In a production-ready version, the following metrics could also be useful:

- 💽 disk usage
- 🔒 SSL certificate expiration date
- 🧾 HTTP response body validation
- 🚪 open ports
- 📶 network latency
- ⏳ request timeout rate
- 🔁 service restart count
- 🚀 last successful deployment version
- 🔔 alert notification history

---

## 🚀 Quick start

Docker is used here to simulate on-premises web servers locally for development and testing.

### 🔐 1) Set up per-server SSH keys

The `docker/ssh-keys` folder stores SSH private and public key files for each monitored server.

- 🔒 Keep private keys out of Git.
- 🚫 This project ignores generated keys with `.gitignore`.
- 🏭 Production deployments should use a safer secret strategy such as Docker secrets, CI/CD secrets, SSH agent forwarding, Vault, secret managers, or secure mounted volumes.

**Important changes:**
- **No default SSH key**: The system no longer uses `/opt/monitoring-ssh/server_monitor` as a fallback.
- **Per-server keys required**: Each SSH server must have its own private key configured during creation or edit.
- **Private key registration**: You paste SSH private keys in the form; the system saves and manages them.

#### How Per-Server SSH Keys Work

1. When you create or edit a server with `connection_type = ssh`, paste the SSH private key into the **SSH Private Key** field
2. The system validates the private key format (must be OpenSSH, RSA, EC, or DSA format)
3. The private key is saved as a file inside `/opt/monitoring-ssh` with permission `600`
4. The matching public key is automatically generated with permission `644`
5. The private key file path is stored in the database's `ssh_key_path` column
6. Private key content is **never stored in the database**, only the file path
7. The monitoring service uses the specified key path for SSH connections

#### Example: Creating SSH Servers in the UI

1. Click **New** to create a new server
2. Enter server name: `External Production Server`
3. Select **Connection Type**: `ssh`
4. Enter hostname/IP, SSH user, and SSH port
5. **Paste your SSH private key** into the **SSH Private Key** textarea
6. Click **Create server**

The system generates:
- Private key file: `docker/ssh-keys/external_production_server_20260605_143210`
- Public key file: `docker/ssh-keys/external_production_server_20260605_143210.pub`
- Database stores: `/opt/monitoring-ssh/external_production_server_20260605_143210`

The generated public key is displayed after creation so you can copy it to the remote server's `~/.ssh/authorized_keys`.

#### Example: Demo Keys for Local Testing

For local development with the included SSH test targets:

```bash
mkdir -p docker/ssh-keys
ssh-keygen -t rsa -b 4096 -f docker/ssh-keys/server3_20260603 -N ""
ssh-keygen -t rsa -b 4096 -f docker/ssh-keys/server5_20260603 -N ""
chmod 600 docker/ssh-keys/server3_20260603
chmod 644 docker/ssh-keys/server3_20260603.pub
chmod 600 docker/ssh-keys/server5_20260603
chmod 644 docker/ssh-keys/server5_20260603.pub
```

The database seed initializes seeded servers with:
- **Server 3 SSH**: uses `/opt/monitoring-ssh/server3_20260603`
- **Server 5 SSH**: uses `/opt/monitoring-ssh/server5_20260603`

#### API Example: Creating an SSH Server with a Private Key

```bash
curl -X POST http://localhost:8080/api/servers \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "prod-server",
    "connection_type": "ssh",
    "ip_address": "10.0.0.5",
    "ssh_user": "ubuntu",
    "ssh_port": 22,
    "ssh_private_key": "-----BEGIN OPENSSH PRIVATE KEY-----\n...\n-----END OPENSSH PRIVATE KEY-----",
    "web_server_type": "nginx",
    "is_active": 1,
    "monitor_usage": 1
  }'
```

#### File Naming Convention

When a private key is registered:
- Sanitize server name: lowercase, replace spaces/special characters with underscores
- Format: `{sanitized_name}_{YYYYMMDD_His}`
- Example: `external_production_server_20260605_143210`

Both private and public key files use the same base name with `.pub` extension for the public key.

### 🐳 2) Start or reset the stack

```bash
./scripts/reset_environment.sh
```

The reset script performs a clean local rebuild: it removes project containers, local project images, orphan containers, project volumes/database data, and `vendor/`, then rebuilds images without cache and runs `composer install` from zero.

If you also want to remove `composer.lock`, run:

```bash
REMOVE_COMPOSER_LOCK=1 ./scripts/reset_environment.sh
```

### 🌐 3) Open the app

- 🖥️ Frontend UI: `http://localhost:8080/public/`
- 🔌 API base URL: `http://localhost:8080/api`

### 🌱 4) Seeded demo targets

The database seed creates six monitored records:

| Seed record | Target | Monitoring type | Notes |
| --- | --- | --- | --- |
| `server_1` | `server_1` | `docker` | Local nginx container monitored through Docker |
| `server_2` | `server_2` | `docker` | Local nginx container monitored through Docker |
| `Server 3 SSH` | `server_3` | `ssh` | Local nginx target monitored through SSH |
| `Server 4 HTTP` | `server_4` | `http` | Local nginx target monitored through HTTP |
| `Server 5 SSH` | `server_5` | `ssh` | Local nginx target monitored through SSH |
| `Server 5 HTTP` | `server_5` | `http` | Same infrastructure target monitored through HTTP |

`server_5` is intentionally duplicated in the database with one SSH record and one HTTP record to demonstrate different monitoring strategies for the same target.

At the infrastructure level:

- 🐳 `server_1` and `server_2` are local nginx containers used for Docker-based checks.
- 🌐 `server_3`, `server_4`, and `server_5` support HTTP and SSH for local testing.

Exposed local test ports:

| Target | HTTP | SSH |
| --- | --- | --- |
| `server_3` | `localhost:8083` | `localhost:2223` |
| `server_4` | `localhost:8084` | `localhost:2224` |
| `server_5` | `localhost:8085` | `localhost:2225` |

#### SSH Key Validation and Error Handling

**Private key format validation:**
The system accepts the following private key types:
- `-----BEGIN OPENSSH PRIVATE KEY-----`
- `-----BEGIN RSA PRIVATE KEY-----`
- `-----BEGIN EC PRIVATE KEY-----`
- `-----BEGIN DSA PRIVATE KEY-----`

**Monitoring errors (when checking an SSH server):**
- `SSH private key is not configured for this server.` → No `ssh_key_path` in the database
- `SSH private key file was not found.` → File at `ssh_key_path` does not exist
- `SSH private key file is not readable.` → File permission issue (should be `600`)
- `SSH connection failed. Check host, port, user, private key, and authorized_keys.` → SSH authentication failed
- `Could not generate SSH public key from the provided private key.` → Invalid key format or ssh-keygen error

---

## ✅ Core features

- [x] ➕ Create, read, update, and delete servers
- [x] 🔌 Trigger monitoring runs from the API
- [x] 🖥️ Trigger monitoring runs from CLI
- [x] 💾 Persist monitoring history
- [x] 🟢 Show latest status in the UI
- [x] 🐳 Monitor Docker containers
- [x] 🌐 Monitor HTTP endpoints
- [x] 🔐 Monitor SSH-accessible hosts with per-server SSH private keys
- [x] 📈 Collect CPU and memory usage only for configured servers
- [x] 🔑 Register SSH private keys through the form
- [x] 🔑 Automatically generate and store public keys
- [x] 🚫 Prevent SSH key content from being stored in the database

---

## 🔌 API endpoints

| Method | Route | Purpose |
| --- | --- | --- |
| `GET` | `/api/servers` | List all servers with latest check metadata |
| `GET` | `/api/servers/{id}` | Get one server |
| `POST` | `/api/servers` | Create a server |
| `PUT` | `/api/servers/{id}` | Update a server |
| `DELETE` | `/api/servers/{id}` | Delete a server |
| `GET` | `/api/servers/{id}/checks` | Get monitoring history for one server |
| `POST` | `/api/monitoring/run` | Execute a monitoring batch |

---

## 🧪 Example API usage

### ➕ Create an SSH server

```bash
curl -X POST http://localhost:8080/api/servers \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "prod-host",
    "connection_type": "ssh",
    "ip_address": "10.0.0.5",
    "ssh_user": "ubuntu",
    "ssh_port": 22,
    "web_server_type": "nginx",
    "is_active": 1,
    "monitor_usage": 1
  }'
```

### 📋 List all servers

```bash
curl http://localhost:8080/api/servers
```

### 📊 Get checks for server `1`

```bash
curl http://localhost:8080/api/servers/1/checks
```

### ▶️ Trigger monitoring

```bash
curl -X POST http://localhost:8080/api/monitoring/run \
  -H 'Content-Type: application/json' \
  -d '{}'
```

Expected response shape:

```json
{
  "message": "Monitoring run completed.",
  "summary": {
    "total_checked": 6,
    "success_count": 6,
    "error_count": 0
  }
}
```

---

## 🖥️ Run monitoring from CLI

The same monitoring service can also be executed from the command line:

```bash
docker compose exec php_apache php scripts/monitor_servers.php
```

Example cron entry for scheduled monitoring:

```bash
* * * * * docker compose exec -T php_apache php scripts/monitor_servers.php >> /var/log/server-monitoring.log 2>&1
```

---

## 🧪 Local testing commands

### 🔌 API

```bash
curl http://localhost:8080/api/servers
curl -X POST http://localhost:8080/api/monitoring/run
```

### 🌐 HTTP access to simulated servers

```bash
curl http://localhost:8083
curl http://localhost:8084
curl http://localhost:8085
```

### 🔐 SSH access to simulated servers

```bash
ssh -i docker/ssh-keys/server3_20260603 monitor@localhost -p 2223
ssh -i docker/ssh-keys/server5_20260603 monitor@localhost -p 2225
```

`server_4` is monitored over HTTP in the seeded dataset and does not include a demo SSH authorized key by default.

---

## 🎬 Demo scenario for reviewers

Want to see the monitoring logic react to change? Try this:

### 🛑 Stop one Docker-monitored container

```bash
docker compose stop server_1
```

### ▶️ Run monitoring again

```bash
curl -X POST http://localhost:8080/api/monitoring/run \
  -H 'Content-Type: application/json' \
  -d '{}'
```

### 📜 Inspect the check history

```bash
curl http://localhost:8080/api/servers/1/checks
```

You should see a newer check for `server_1` with a non-running status such as:

- `stopped`
- `not_found`
- `error`

---

## 🏁 Highlights

- 🚫 **No framework dependency**: routing, wiring, and organization are handled manually.
- 🧩 **Good separation of concerns**: controllers, services, repositories, and models are split clearly.
- 🐳 **Infra awareness**: the app interacts with Docker for real monitoring behavior.
- 🕒 **Operational mindset**: checks are not just live; they are stored historically.
- 🧑‍💻 **Product completeness**: backend API, database, Docker environment, and UI are all included.