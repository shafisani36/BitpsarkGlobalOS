# Dependency Rules

1. **Domain Isolation:** `Domain/` must not import `Illuminate\Http\*`, Eloquent models, or Presentation controllers.
2. **Database Isolation:** Modules must never query another module's internal database tables directly.
3. **Infrastructure Boundary:** Modules must not depend on another module's `Infrastructure/` layer; use `Interfaces/Contracts/` or versioned integration events.
4. **Shared Purity:** `App\Shared\*` must not depend on `App\Modules\*` or `App\Kernel\*`.
5. **Kernel Purity:** `App\Kernel\*` must not depend on concrete business modules (`App\Modules\*`).
6. **Inward Dependencies:** `Presentation/` calls `Application/` services or command/query handlers, never `Infrastructure/` persistence directly.

Automated enforcement is provided in `backend/tests/Architecture/BoundaryRulesTest.php`.
