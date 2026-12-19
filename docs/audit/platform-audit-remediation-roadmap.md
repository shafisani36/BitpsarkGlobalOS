# Platform Audit — Remediation Roadmap

1. **[P1] `AUD-001` & `AUD-002`:** Add `frontend/src/vite-env.d.ts` and configure Vitest DOM testing so `npm run build` and `npm test` pass cleanly.
2. **[P1] `AUD-004` & `AUD-006`:** Update `frontend/src/services/api-client/index.ts` to send `X-Organization-Id` and `credentials: 'include'`.
3. **[P1] `AUD-003`:** Update `AuthController::login()` so users with `mfa_enabled = true` are NOT granted an authenticated session until they pass `/api/v1/auth/mfa/challenge` (TOTP or recovery code), with regression tests.
4. **[P1] `AUD-005`:** Enforce `RbacService::allows()` in `CustomerController` and `ProjectController`, with regression tests proving unprivileged members are denied (`403`).
5. **[P2] `AUD-007`:** Register `IdempotencyMiddleware` in `backend/bootstrap/app.php` API middleware stack.
