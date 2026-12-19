#!/usr/bin/env bash
set -euo pipefail

echo "Bootstrapping Bitspark Platform..."

if [ ! -f backend/.env ] && [ -f backend/.env.example ]; then
  cp backend/.env.example backend/.env
  echo "Created backend/.env"
fi

if [ ! -f frontend/.env ] && [ -f frontend/.env.example ]; then
  cp frontend/.env.example frontend/.env
  echo "Created frontend/.env"
fi

echo "Setup complete. Run 'make up' to start the Docker stack."
