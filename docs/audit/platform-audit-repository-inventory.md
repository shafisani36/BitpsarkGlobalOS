# Platform Audit — Repository Inventory

**Date:** 2026-12-19  
**Git Branch:** `main` (HEAD `e5c07c6`)  
**Total Project-Owned Files Inventoried:** `350+` (350 in subdirectories + root files)

## Inspected Directories
- `backend/`: `app/Kernel/` (`Audit`, `Authorization`, `Communication`, `Entitlement`, `Identity`, `ModuleRegistry`, `Subscription`, `Tenancy`, `Workflow`), `app/Modules/` (`CRM`, `HR`, `Finance`), `app/Shared/`, `app/Http/`, `config/`, `database/`, `routes/`, `tests/`
- `frontend/`: `src/{app,kernel,modules,services,shared}/`, `package.json`, `tsconfig.json`, `vite.config.ts`
- `packages/`: `contracts/`, `sdk/`
- `infrastructure/`: `docker/`, `local/`, `aws/`, `terraform/`
- `docs/`, `scripts/`, `tools/`, `.github/workflows/`

## Excluded Directories
- `backend/vendor/` (132 Composer packages; verified via `composer audit`)
- `frontend/node_modules/` (third-party npm packages)
- `backend/bootstrap/cache/`, `backend/storage/logs/`, `frontend/dist/` (runtime/build artifacts)
