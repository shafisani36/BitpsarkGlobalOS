# Local Docker Infrastructure

## Services & Ports
- **Nginx (Backend API):** `http://localhost:8000`
- **Frontend (Vite SPA):** `http://localhost:5173`
- **PostgreSQL 16:** `localhost:5432`
- **Redis 7:** `localhost:6379`
- **Mailpit UI / SMTP:** `http://localhost:8025` / `localhost:1025`
- **MinIO S3 / Console:** `http://localhost:9000` / `http://localhost:9001`

## Useful Commands
```bash
docker compose up -d
docker compose ps
docker compose logs -f
docker compose down
```

> **Warning:** `docker compose down -v` deletes named volumes (`postgres_data`, `redis_data`, `minio_data`) and wipes all local persistent data.
