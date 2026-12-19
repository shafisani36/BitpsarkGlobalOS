# Phase 3 — Local & CI Execution Guide

## Local Docker Execution
```bash
cp .env.docker.example .env
cp backend/.env.example backend/.env
docker compose up -d
docker compose exec backend composer install
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate --seed
docker compose exec backend composer validate --strict
docker compose exec backend ./vendor/bin/pint --test
docker compose exec backend ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec backend ./vendor/bin/pest
```
