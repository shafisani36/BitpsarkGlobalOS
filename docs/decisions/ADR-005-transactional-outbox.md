# ADR-005: Transactional Outbox & Idempotent Consumers

- **Status:** Accepted
- **Context:** Publishing queue events before DB commit causes phantom events; at-least-once delivery can cause duplicate side effects.
- **Decision:** Persist `outbox_messages` in the same DB transaction as domain state changes, dispatch asynchronously to Redis queues, and deduplicate consumers via `inbox_messages`.
- **Consequences:** Guarantees atomic state + event persistence and safe retries.
