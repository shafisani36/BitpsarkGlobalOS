# Platform Audit — Code Quality Report

- **PHPStan / Larastan Level 6:** `189/189` files — **0 errors**
- **Laravel Pint:** `239` files — **PASS**
- **Composer Audit:** `No security vulnerability advisories found.`
- **Frontend `npm run build` (`tsc -b && vite build`):** **FAIL (AUD-001)** — `ImportMeta.env` missing `vite/client` types (`vite-env.d.ts` missing).
- **Frontend `npm test` (`vitest run`):** **FAIL (AUD-002)** — `document is not defined` (Vitest environment not configured for DOM).
