# ADR-001: Modular Monolith Architecture

- **Status:** Accepted
- **Context:** BitSpark requires independent business modules (CRM, HR, Finance) with strong boundaries, while keeping local development, transactions, and deployment simple during the foundation phase.
- **Decision:** Adopt a modular monolith in Laravel (`app/Kernel/*` + `app/Modules/*`) with strict inward dependency rules and contract-based cross-module communication.
- **Consequences:** Enables ACID transactions (including transactional outbox) today while keeping future service extraction feasible.
