.PHONY: help up down build logs test lint clean setup

help:
	@echo "Bitspark Platform - Available Commands:"
	@echo "  make setup   - Bootstrap local environment (.env files, dependencies)"
	@echo "  make up      - Start all Docker services in detached mode"
	@echo "  make down    - Stop and remove Docker containers"
	@echo "  make build   - Rebuild Docker images"
	@echo "  make logs    - Tail logs from all containers"
	@echo "  make test    - Run backend and frontend test suites"
	@echo "  make lint    - Run linters across backend, frontend, and packages"
	@echo "  make clean   - Remove build artifacts and caches"

setup:
	bash scripts/setup.sh

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

logs:
	docker compose logs -f

test:
	docker compose exec backend php artisan test
	npm --prefix frontend test

lint:
	docker compose exec backend ./vendor/bin/pint --test
	npm --prefix frontend run lint

clean:
	rm -rf frontend/dist packages/*/dist backend/bootstrap/cache/*.php
