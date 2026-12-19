# ADR-002: REST-First API Strategy

- **Status:** Accepted
- **Context:** External and first-party SPA clients need predictable, cacheable, well-documented endpoints.
- **Decision:** Use versioned REST (`/api/v1/...`) with a standardized JSON envelope (`success`, `data`/`error`, `meta.request_id`) and OpenAPI 3.1 specifications.
- **Consequences:** Clear contracts, native HTTP status semantics, and straightforward rate limiting/idempotency.
