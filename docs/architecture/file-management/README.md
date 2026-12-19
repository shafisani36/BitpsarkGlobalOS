# BitSpark AI Platform — Enterprise File & Document Management (`App\Kernel\FileManagement`)

Centralized, security-critical, multi-tenant document infrastructure serving CRM, HR, Finance, Projects, and Agentic AI tools.

## Documents

- [architecture.md](./architecture.md) — Bounded context, trust boundaries, upload/scan/publish/download flows.
- [threat-model.md](./threat-model.md) — Threat actors, attack vectors, and fail-closed controls.
- [data-model.md](./data-model.md) — PostgreSQL schema, composite tenant foreign keys, immutable versions, and audit tables.
- [encryption-architecture.md](./encryption-architecture.md) — Envelope encryption (AES-256-GCM + AAD), KMS providers, and production key guards.
- [api-contracts.md](./api-contracts.md) — HTTP endpoints, internal PHP contracts, and AI tool specifications.
