# Platform Audit — Master Report & Remediation Roadmap

**Total Findings:** `7` (`0` P0, `5` P1, `2` P2)

| ID | Severity | Category | File | Description | Fix |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `AUD-001` | **P1** | Frontend Build | `frontend/src/vite-env.d.ts` | `tsc -b` fails on `import.meta.env` | Add `/// <reference types="vite/client" />` |
| `AUD-002` | **P1** | Frontend Tests | `frontend/vite.config.ts` | `vitest` fails with `document is not defined` | Add `jsdom` / happy-dom or vitest DOM config |
| `AUD-003` | **P1** | Security (MFA) | `AuthController.php` | Full session granted before MFA verification | Gate `mfa_enabled` login behind `mfa_verified` session flag or challenge |
| `AUD-004` | **P1** | Integration | `frontend/src/services/api-client/index.ts` | Sends `X-Tenant-ID` instead of `X-Organization-Id` | Align header to `X-Organization-Id` |
| `AUD-005` | **P1** | Authorization | `CustomerController.php`, `ProjectController.php` | Missing `RbacService::allows()` checks | Enforce `crm.customers.*` and `projects.*` via `RbacService` |
| `AUD-006` | **P2** | Integration | `frontend/src/services/api-client/index.ts` | Missing `credentials: 'include'` for Sanctum SPA | Add `credentials: 'include'` |
| `AUD-007` | **P2** | API Reliability | `backend/bootstrap/app.php` | `IdempotencyMiddleware` not attached to API group | Prepend/append `IdempotencyMiddleware` to `api` middleware |
