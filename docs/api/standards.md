# API Standards

- **Versioning:** All endpoints live under `/api/v1/`.
- **Envelope:** Every response includes `success` (`true`/`false`), `data` or `error`, and `meta.request_id`.
- **Correlation:** `X-Request-Id` is accepted on incoming requests or generated as a UUIDv4, attached to logs, and returned in response headers and `meta.request_id`.
- **Security:** Never return stack traces, SQL queries, or internal file paths in API error responses.
