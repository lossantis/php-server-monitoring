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

Cadence lets a user:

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

### 1) Start the stack

```bash
docker compose up -d --build
```

### 2) Open the app

- 🖥️ Frontend UI: `http://localhost:8080/public/`
- 🔌 API base URL: `http://localhost:8080/api`

### 3) Seeded demo targets

The database is initialized with two Docker-monitored demo servers:

- `server_1`
- `server_2`

These correspond to the sample nginx containers started by `docker-compose.yml`.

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
    "web_server_type": "nginx"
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
    "total_checked": 2,
    "success_count": 2,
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

