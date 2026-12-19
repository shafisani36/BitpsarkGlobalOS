# ADR-003: PostgreSQL Logical Schema Strategy

- **Status:** Accepted
- **Context:** Multiple modules and platform subsystems share one PostgreSQL cluster in the foundation milestone.
- **Decision:** Use a single PostgreSQL database (`bitspark`) with logical schemas (`platform`, `identity`, `crm`, `hr`, `finance`, `projects`, `inventory`, `integration`, `audit`) and explicit ownership per module.
- **Consequences:** Preserves cross-table foreign keys within a schema and simplifies backups while enforcing logical boundaries.
