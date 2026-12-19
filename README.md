# BitSpark AI Platform

An enterprise-grade, multi-tenant, modular monolith SaaS platform built with **Laravel 11 (PHP 8.2+)**, **PostgreSQL 16**, **Redis 7**, **React 18 + TypeScript**, and **Docker**.

## Repository Structure

```text
bitspark-platform/
├── backend/            # Laravel 11 modular monolith (Kernel, Modules, Shared, Http)
├── frontend/           # React + TypeScript + Vite modular SPA
├── packages/           # Shared OpenAPI contracts and TypeScript SDK
├── infrastructure/     # Dockerfiles, Nginx, local/AWS setup, Terraform
├── docs/               # Architecture, API (OpenAPI 3.1), Database, Security, ADRs
├── scripts/            # Bootstrap and automation scripts
├── tools/              # Workspace verification utilities
└── .github/workflows/  # CI quality, test, and dependency-audit pipelines
```

## Local Development

### Prerequisites
- Docker & Docker Compose
- PHP 8.2+ & Composer (for local CLI/IDE tooling)
- Node.js 20+ & npm

### Quick Start
```bash
cp .env.docker.example .env
cp backend/.env.example backend/.env
docker compose up -d
```

See [docs/deployment/local-development.md](docs/deployment/local-development.md) and [CONTRIBUTING.md](CONTRIBUTING.md) for full details.
