# 🚦 Server Monitoring Dashboard & REST API

> A lightweight **PHP 8.4 monitoring platform** built without a framework to manage servers, trigger health checks, and review monitoring history.

## 👋 Summary

`Server monitoring` is a portfolio-ready backend project that shows I can build a complete product with:

- 🧱 **Clean layered architecture** in plain PHP
- 🔌 **REST API design** with CRUD + monitoring actions
- 🐳 **Dockerized local environment**
- 🗄️ **MySQL persistence** for servers and check history
- 🖥️ **Simple frontend dashboard** for operators
- 🩺 **Real monitoring workflows** for Docker, HTTP, and SSH targets

If you want a quick read: this project demonstrates **backend fundamentals, system thinking, API design, infrastructure awareness, and pragmatic product delivery**.

---

## ✨ What the project does

System monitoring lets a user:

- ➕ create monitored servers
- 📝 edit or delete existing servers
- 👀 list all servers with their latest status
- ▶️ trigger a monitoring run on demand
- 🧾 inspect historical check results per server
- 🔍 monitor different target types:
  - `docker`
  - `http`
  - `ssh`

The monitoring engine records useful operational signals such as:

- status (`running`, `stopped`, `not_found`, `unreachable`, `error`)
- HTTP status code
- response time
- CPU usage
- memory usage
- error message

Server inclusion and usage-metrics collection are configured independently:

- `is_active` defines whether the server is included in the monitoring process.
- `monitor_usage` defines whether CPU and memory usage should be collected for that server.

This supports the requirement that all active servers are checked for availability, while only selected servers collect CPU/memory metrics.

---

## 🧠 Why this is interesting technically

This is not just a CRUD app.

It combines:

- 📡 **network checks** with `curl`, `ping`, and `ssh`
- 🐳 **container introspection** with `docker inspect`, `docker stats`, and `docker exec`
- 🏗️ **service/repository separation**
- 🧰 **manual routing and dependency wiring** in native PHP
- 📚 **historical monitoring storage** in MySQL
- 🖼️ **small frontend UI** that consumes the same API

---

## 🛠️ Tech stack

| Layer | Tools |
| --- | --- |
| 👨‍💻 Language | PHP 8.4 |
| 🌐 Web server | Apache |
| 🗃️ Database | MySQL 8.4 |
| 🐳 Dev environment | Docker Compose |
| 🎨 Frontend | HTML, CSS, JavaScript, jQuery |
| 🔌 API style | REST |
| 🧪 Monitoring methods | Docker CLI, HTTP requests, SSH commands |

---

## ER Diagram

```mermaid
erDiagram
  SERVERS ||--o{ SERVER_CHECKS : has

  SERVERS {
    int id PK
    varchar name
    enum connection_type
    varchar host
    varchar ip_address
    int port
    varchar docker_container_name
    varchar ssh_user
    int ssh_port
    varchar web_server_type
    boolean monitor_usage
    boolean is_active
    datetime created_at
    datetime updated_at
  }

  SERVER_CHECKS {
    int id PK
    int server_id FK
    enum status
    int http_status_code
    decimal response_time_ms
    decimal cpu_usage_percent
    decimal memory_usage_percent
    text error_message
    datetime checked_at
  }
  ```

---


## 🏛️ Architecture at a glance

```mermaid
flowchart LR
    UI[🖥️ Frontend Dashboard] --> API[🔌 API Router]
    API --> CTRL[🎮 Controllers]
    CTRL --> SVC[🧠 Services]
    SVC --> REPO[🗄️ Repositories]
    REPO --> DB[(MySQL)]
    SVC --> MON[🩺 Monitoring Commands]
    MON --> DOCKER[🐳 Docker targets]
    MON --> HTTP[🌍 HTTP targets]
    MON --> SSH[🔐 SSH targets]
```

---

## 🚀 Quick start

Docker is used here to simulate on-premises web servers locally for development and testing.

### 1) Generate local development SSH keys

The `docker/ssh-keys` folder is for local demo/development only.

- Keep private keys out of Git.
- This project ignores generated keys with `.gitignore`.
- Production deployments should use a safer secret strategy (Docker secrets, CI/CD secrets, SSH agent forwarding, Vault/secret managers, or secure mounted volumes).

```bash
mkdir -p docker/ssh-keys
touch docker/ssh-keys/.gitkeep
ssh-keygen -t rsa -b 4096 -f docker/ssh-keys/server_monitor -N ""
```

### 2) Start or reset the stack

```bash
./scripts/reset_environment.sh
```

The reset script performs a clean local rebuild: it removes project containers, local project images, orphan containers, project volumes/database data, and `vendor/`, then rebuilds images without cache and runs `composer install` from zero.

If you also want to remove `composer.lock`, run:

```bash
REMOVE_COMPOSER_LOCK=1 ./scripts/reset_environment.sh
```

### 3) Open the app

- 🖥️ Frontend UI: `http://localhost:8080/public/`
- 🔌 API base URL: `http://localhost:8080/api`

### 4) Seeded demo targets

Current seeded monitoring records:

- `Server 3 SSH` -> `server_3` monitored via `ssh`
- `Server 4 HTTP` -> `server_4` monitored via `http`
- `Server 5 SSH` -> `server_5` monitored via `ssh`
- `Server 5 HTTP` -> `server_5` monitored via `http`

`server_5` is intentionally duplicated in the database with one SSH record and one HTTP record.

At the infrastructure level, `server_3`, `server_4`, and `server_5` each support both HTTP and SSH.

Exposed local test ports:

- `server_3`: HTTP `localhost:8083`, SSH `localhost:2223`
- `server_4`: HTTP `localhost:8084`, SSH `localhost:2224`
- `server_5`: HTTP `localhost:8085`, SSH `localhost:2225`

---

## ✅ Core features

- [x] Create, read, update, delete servers
- [x] Trigger monitoring runs from the API
- [x] Trigger monitoring runs from CLI
- [x] Persist check history
- [x] Show latest status in the UI
- [x] Monitor Docker containers
- [x] Monitor HTTP endpoints
- [x] Monitor SSH-accessible hosts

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

## 📬 Example API usage

### Create an SSH server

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

### List all servers

```bash
curl http://localhost:8080/api/servers
```

### Get checks for server `1`

```bash
curl http://localhost:8080/api/servers/1/checks
```

### Trigger monitoring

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

## 💻 Run monitoring from CLI

The same monitoring service can also be executed from the command line:

```bash
docker compose exec php_apache php scripts/monitor_servers.php
```

---

## 🧪 Local testing commands

### API

```bash
curl http://localhost:8080/api/servers
curl -X POST http://localhost:8080/api/monitoring/run
```

### HTTP access to simulated servers

```bash
curl http://localhost:8083
curl http://localhost:8084
curl http://localhost:8085
```

### SSH access to simulated servers

```bash
ssh -i docker/ssh-keys/server_monitor monitor@localhost -p 2223
ssh -i docker/ssh-keys/server_monitor monitor@localhost -p 2224
ssh -i docker/ssh-keys/server_monitor monitor@localhost -p 2225
```

---

## 🧪 Demo scenario for reviewers

Want to see the monitoring logic react to change? Try this:

### Stop one monitored container

```bash
docker compose stop server_1
```

### Run monitoring again

```bash
curl -X POST http://localhost:8080/api/monitoring/run \
  -H 'Content-Type: application/json' \
  -d '{}'
```

### Inspect the check history

```bash
curl http://localhost:8080/api/servers/1/checks
```

You should see a newer check for `server_1` with a non-running status such as:

- `stopped`
- `not_found`

depending on the container state.

---

## 👀 Highlights

- 🧩 **No framework dependency**: routing, wiring, and organization are handled manually.
- 🏗️ **Good separation of concerns**: controllers, services, repositories, and models are split clearly.
- 🐳 **Infra awareness**: the app interacts with Docker for real monitoring behavior.
- 📈 **Operational mindset**: checks are not just live; they are stored historically.
- 🧑‍💻 **Product completeness**: backend API, database, Docker environment, and UI are all included.

