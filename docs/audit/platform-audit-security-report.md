# Platform Audit — Security Report

## Findings Discovered

- **AUD-003 (P1 — Security):** `AuthController::login()` (`backend/app/Kernel/Identity/Presentation/Http/Controllers/AuthController.php`) authenticated the full session even when `mfa_enabled = true`, allowing MFA bypass.
- **AUD-005 (P1 — Authorization):** `CustomerController` and `ProjectController` lacked `RbacService::allows()` checks at the application/controller boundary, allowing any active member (including `viewer`) to create/delete customers or projects.
- **AUD-007 (P2 — API/Idempotency):** `IdempotencyMiddleware` was not attached to `/api/v1` mutating routes (`POST` endpoints).
