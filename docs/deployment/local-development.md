# Local Development Guide

## Prerequisites
- Docker & Docker Compose
- PHP 8.2+ & Composer
- Node.js 20+ & npm

## Starting the Platform
```bash
cp .env.docker.example .env
cp backend/.env.example backend/.env
docker compose up -d
docker compose exec backend composer install
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate
```

## Running Tests & Quality Checks
```bash
docker compose exec backend ./vendor/bin/pint --test
docker compose exec backend ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec backend ./vendor/bin/pest
```
