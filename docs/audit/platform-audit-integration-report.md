# Platform Audit — Integration Report

- **AUD-004 (P1 — Frontend/Backend Integration):** `frontend/src/services/api-client/index.ts` sent `X-Tenant-ID`, whereas `ResolveTenantMiddleware` reads `X-Organization-Id`. Additionally, `ApiClient` omitted `credentials: 'include'` required for Sanctum stateful SPA cookies (`AUD-006`).
- **AUD-001 & AUD-002 (P1 — Frontend Build & Tests):** `tsc -b` failed on `import.meta.env` and `vitest` failed on missing `jsdom` environment.
