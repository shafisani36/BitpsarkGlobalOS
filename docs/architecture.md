# Architecture Overview

Bitspark Platform is organized as a modular monorepo:

- `backend/`: Laravel 11 REST API (`/api/v1`) backed by PostgreSQL and Redis.
- `frontend/`: React 18 + TypeScript + Vite SPA consuming `/api/v1`.
- `packages/contracts/`: OpenAPI 3.1 specification and shared TypeScript types.
- `packages/sdk/`: Typed TypeScript HTTP client (`BitsparkClient`).
- `infrastructure/`: Dockerfiles, Nginx reverse proxy config, and AWS Terraform definitions.
