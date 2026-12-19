# Phase 3 — Security Test & Route Audit Report

## 1. API Security Matrix

| Route | Auth | Tenant | Permission / Entitlement | Rate Limit | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET /api/v1/health/{live,ready}` | Public | N/A | Public probe | Default | Hardened |
| `POST /api/v1/auth/login` | Public | N/A | Lockout (5 fails / 15m) | `throttle:10,1` | Hardened |
| `POST /api/v1/auth/mfa/{enroll,verify,disable}` | `auth:sanctum` | N/A | Password check on disable | Default | Implemented |
| `POST /api/v1/auth/sessions/revoke` | `auth:sanctum` | N/A | Self-revocation | Default | Implemented |
| `GET/POST /api/v1/organizations` | `auth:sanctum` | Membership | Active membership | Default | Hardened |
| `GET /api/v1/modules*` | `auth:sanctum` | Global | Authenticated | `throttle:60,1` | Hardened |
| `POST/PATCH /api/v1/modules*` | `auth:sanctum` | Global | `EnsurePlatformAdmin` | `throttle:60,1` | Hardened |
| `/api/v1/crm/*` | `auth:sanctum` | `ResolveTenantMiddleware` | `EnsureModuleEnabled:crm` | `throttle:60,1` | Hardened |
| `/api/v1/hr/*` | `auth:sanctum` | `ResolveTenantMiddleware` | `EnsureModuleEnabled:hr` | `throttle:60,1` | Hardened |
| `/api/v1/finance/*` | `auth:sanctum` | `ResolveTenantMiddleware` | `EnsureModuleEnabled:finance` | `throttle:60,1` | Hardened |
| `/api/v1/projects*` | `auth:sanctum` | `ResolveTenantMiddleware` | `forTenant()` scoping | `throttle:60,1` | Hardened |

## 2. Security Tests Added (Pending `vendor/` Execution)
- `tests/Security/MfaSecurityTest.php` (TOTP verification & replay protection)
- `tests/Security/IdempotencySecurityTest.php` (Replay & 409 payload mismatch)
- `tests/Security/StorageAndCacheIsolationTest.php` (Tenant cache isolation & path traversal/null-byte/absolute path rejection)
- `tests/Feature/OutboxReliabilityTest.php` (Transactional rollback atomicity)
