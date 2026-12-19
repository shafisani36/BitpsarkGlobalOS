# Contributing to BitSpark AI Platform

## Branching & Commits

- **`main`**: Production-ready releases only.
- **`develop`**: Integration branch.
- **`feature/<scope>`**, **`fix/<scope>`**, **`refactor/<scope>`**, **`hotfix/<scope>`**
- Use [Conventional Commits](https://www.conventionalcommits.org/): `feat(crm): ...`, `fix(tenancy): ...`, `docs(adr): ...`

## Coding Standards

- **PHP (Backend):** PHP 8.2+ with `declare(strict_types=1);`, Laravel Pint formatting, and Larastan static analysis.
- **TypeScript (Frontend & Packages):** Strict mode enabled (`strict: true`), ESLint clean.
- **Architecture Boundaries:** Respect `Kernel`, `Modules`, `Shared`, and `Http` dependency rules. Never query another module's internal database tables directly.

## Pull Request Checklist

1. Code passes `composer quality` (Pint + PHPStan) and `composer test` (Pest + Architecture tests).
2. No `.env` files, credentials, or secrets are committed.
3. Migrations include safe `down()` methods and explicit indexes/foreign keys.
4. Relevant docs and OpenAPI specs are updated.
