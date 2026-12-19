# Phase 3 — Known Risks & Deferred Work

1. **Runtime Execution Pending:** `composer install`, PostgreSQL/Redis integration tests, Pest, Larastan, and Pint have not executed in this sandbox due to missing `vendor/` and stopped Docker daemon.
2. **PostgreSQL Row-Level Security (RLS):** Deferred until live PostgreSQL container verification; currently enforced at application + repository + foreign-key layers.
3. **MFA Enforcement at Login:** `AuthController::login()` flags `mfa_required: true`, and `MfaController` handles enrollment/verification/disablement; full two-step login token challenge gate should be wired in Phase 4.
4. **Permissions Matrix Storage:** `PermissionGate` uses a static role-permission map; database-backed custom roles can be added in Phase 4 without changing the `PermissionGate::allows()` contract.
