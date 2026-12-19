# Implementation Roadmap

| Phase | Scope | Status | Key Deliverables |
| :--- | :--- | :--- | :--- |
| **Phase 1** | Monorepo Foundation | In Progress | Git init, `.gitattributes`, `CONTRIBUTING.md`, root `README.md`, `docs/` hierarchy |
| **Phase 2** | Laravel Backend Config | Pending | `composer.json` (Pest/Larastan/Pint, `App\Shared\` PSR-4), `config/*`, `.env.example`, PHP config docs |
| **Phase 3** | Backend Architecture | Pending | `Kernel/{Identity,Tenancy,Authorization,Communication,Observability}`, `Shared/`, `Http/Middleware/`, boundary docs |
| **Phase 4** | Docker Infrastructure | Pending | Pinned `docker-compose.yml` (+Mailpit, MinIO, queue-worker, scheduler), `.env.docker.example`, `infrastructure/{local,aws}/README.md` |
| **Phase 5** | Database Conventions | Pending | PostgreSQL schema migrations, core tables (`organizations`, `organization_memberships`, `organization_modules`, `outbox_messages`, `inbox_messages`), `docs/database/*` |
| **Phase 6** | API Infrastructure | Pending | `ApiResponse`, `RequestIdMiddleware`, `/api/v1/health/{live,ready}`, `docs/api/openapi.yaml` & `v1/*.yaml` |
| **Phase 7** | Testing & Quality | Pending | `pint.json`, `phpstan.neon`, `tests/{Unit,Feature,Integration,Architecture,Security}`, `.github/workflows/{backend-quality,backend-tests,dependency-audit}.yml` |
| **Phase 8** | Identity & Tenancy | Pending | Sanctum SPA auth endpoints, `TenantContext` service, `ResolveTenantMiddleware`, membership & cross-tenant isolation tests |
| **Phase 9** | Module Registry | Pending | `ManifestValidator` (circular dep & semver checks), `CapabilityRegistry`, `OrganizationModule` activation |
| **Phase 10** | Communication Infra | Pending | `IntegrationEvent`, `OutboxRecorder`, `DispatchOutboxCommand`, `InboxGuard`, tenant-aware queued jobs |
