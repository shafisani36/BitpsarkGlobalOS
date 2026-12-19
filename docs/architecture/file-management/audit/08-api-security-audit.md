# 08 — API and Web Security Audit

## 1. Route & Middleware Posture (`routes/api.php`)
- Authenticated routes (`/api/v1/files/*`): guarded by `auth:sanctum`, `ResolveTenantMiddleware`, `throttle:60,1`, and integer `whereNumber('fileId')` constraints.
- Public share route (`GET /api/v1/file-shares/{token}`): guarded by `throttle:30,1`, SHA-256 token lookup, expiration, revocation, `max_downloads`, and organization operational status check (FM-03).

## 2. Response & Header Hardening
- Downloads set `Content-Type`, sanitized `Content-Disposition: attachment; filename="..."` (quotes/CR/LF stripped), `X-Content-Type-Options: nosniff`, and `Cache-Control: private, no-store`.
- `FileVersion::$hidden` and `FileShare::$hidden` prevent `encrypted_dek`, `encryption_iv`, `encryption_tag`, `object_key`, and `token_hash` from ever serializing in JSON responses.
