# Threat Model — BitSpark AI Platform

## Assets
- Multi-tenant business data (`crm_customers`, `projects`, future HR/Finance tables)
- User credentials, Sanctum sessions, MFA secrets
- Immutable audit trail (`audit_logs`)
- Module registry & service providers

## Key Threats & Controls
1. **Cross-Tenant IDOR:** Mitigated via `ResolveTenantMiddleware` (active membership check), `BelongsToTenant` trait, explicit `forTenant()` scoping, and `TenantCache`/`TenantStorage` key/path prefixing.
2. **Privilege Escalation:** Mitigated via `EnsurePlatformAdmin` (separating platform super-admin from org admin) and deny-by-default `PermissionGate`.
3. **Brute Force / Credential Stuffing:** Mitigated via `throttle:10,1` on `/api/v1/auth/login` and 5-attempt 15-minute account lockout (`locked_until`).
4. **Untrusted Module Code Execution:** Mitigated via `EnsurePlatformAdmin` on module registration/toggling and `ManifestValidator` namespace (`App\Modules\*`) + `ServiceProvider` inheritance checks.
5. **Audit Tampering / Secret Leakage:** Mitigated via `AuditLog` model immutability guards and `AuditLogger` key redaction.
