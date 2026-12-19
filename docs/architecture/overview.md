# BitSpark AI Platform — Architecture Overview

BitSpark AI Platform is structured as a **multi-tenant modular monolith** built on Laravel 11 and React 18.

## Architectural Layers

- **`app/Kernel/`**: Platform-wide infrastructure (`Identity`, `Tenancy`, `Authorization`, `ModuleRegistry`, `Communication`, `Observability`).
- **`app/Modules/`**: Independent business domains (`CRM`, `HR`, `Finance`, etc.), each owning its own Domain, Application, Infrastructure, Presentation, Database, and AI tools.
- **`app/Shared/`**: Pure cross-cutting primitives (base `DomainException`, `Uuid`, `RequestContext`). Never holds module business logic.
- **`app/Http/`**: Platform-level HTTP controllers, middleware, and standardized `ApiResponse` formatting.
