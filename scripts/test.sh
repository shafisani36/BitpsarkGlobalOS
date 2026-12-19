#!/usr/bin/env bash
set -euo pipefail

echo "Running Bitspark Platform test suite..."
docker compose exec -T backend php artisan test
npm --prefix frontend test
