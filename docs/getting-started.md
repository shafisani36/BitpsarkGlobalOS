# Getting Started

## Prerequisites

- Docker & Docker Compose
- PHP 8.2+ & Composer (for local backend development without Docker)
- Node.js 20+ & npm (for local frontend/package development)

## Quick Start

1. Copy environment templates:
   ```bash
   bash scripts/setup.sh
   ```
2. Start the stack:
   ```bash
   make up
   ```
3. Access services:
   - Frontend: http://localhost:5173
   - Backend API: http://localhost:8000/api/v1/health
