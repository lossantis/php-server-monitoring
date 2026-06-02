# Cadence PHP REST API

Pure PHP 8.4 REST API (no framework) for server management and checks.

## Run with Docker

```bash
docker compose up --build -d
```

API base URL:

- `http://localhost:8080/api`

## Routes

- `GET /api/servers`
- `GET /api/servers/{id}`
- `POST /api/servers`
- `PUT /api/servers/{id}`
- `DELETE /api/servers/{id}`
- `GET /api/servers/{id}/checks`

## Example request

```bash
curl -X POST http://localhost:8080/api/servers \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "prod-host",
    "connection_type": "ssh",
    "ip_address": "10.0.0.5",
    "ssh_user": "ubuntu",
    "ssh_port": 22
  }'
```

