#!/usr/bin/env node

import { existsSync } from 'node:fs';
import { resolve } from 'node:path';

const requiredPaths = [
  'backend/composer.json',
  'frontend/package.json',
  'packages/contracts/openapi.yaml',
  'packages/sdk/package.json',
  'infrastructure/docker/backend/Dockerfile',
  'docker-compose.yml',
];

const missing = requiredPaths.filter((p) => !existsSync(resolve(process.cwd(), p)));

if (missing.length > 0) {
  console.error('Missing required workspace files:', missing);
  process.exit(1);
}

console.log('All required Bitspark workspace files are present.');
