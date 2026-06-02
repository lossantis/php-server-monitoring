# Cadence PHP REST API

Pure PHP 8.4 REST API (no framework) for server management and monitoring checks.

## Start the stack

```bash
docker compose up -d --build
```

## Access points

- Frontend UI: `http://localhost:8080/public/`
- API base URL: `http://localhost:8080/api`

## API routes

- `GET /api/servers`
- `GET /api/servers/{id}`
- `POST /api/servers`
- `PUT /api/servers/{id}`
- `DELETE /api/servers/{id}`
- `GET /api/servers/{id}/checks`
- `POST /api/monitoring/run`

## Test the API with curl

Create a server:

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

List servers:

```bash
curl http://localhost:8080/api/servers
```

Get checks for server `1`:

```bash
curl http://localhost:8080/api/servers/1/checks
```

## Run monitoring from API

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

## Run monitoring manually with script

Use the same monitoring service via CLI:

```bash
docker compose exec php_apache php scripts/monitor_servers.php
```

## Stop `server_1` and observe status change

Stop the container:

```bash
docker compose stop server_1
```

Run monitoring again (API route):

```bash
curl -X POST http://localhost:8080/api/monitoring/run -H 'Content-Type: application/json' -d '{}'
```

Then inspect checks for `server_1`:

```bash
curl http://localhost:8080/api/servers/1/checks
```

You should see a newer check for `server_1` with a non-running status (for example `stopped` or `not_found`, depending on container state).

