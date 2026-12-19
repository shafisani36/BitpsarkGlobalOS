# Phase 3 — Environment Compatibility Matrix

| Component | Installed | Target | Compatibility |
| :--- | :--- | :--- | :--- |
| **PHP** | `8.2.12` (`C:\xampp\php\php.exe`) | `8.4` | Compatible with Laravel 11/12; **Blocked** for Laravel 13 (requires `>= 8.3`) |
| **Laravel** | `^11.0` (`composer.json`) | `13` | Stay on `^11.0` (or `^12.0`) until PHP `>= 8.3` is installed |
| **PostgreSQL** | `16.6-alpine` (Docker Compose) | `16.x` | Compatible; Docker daemon not running in sandbox |
| **Redis** | `7.4.1-alpine` (Docker Compose) | `7.4.x` | Compatible; Docker daemon not running in sandbox |
| **Composer** | `2.10.3` | `2.x` | Compatible; Packagist SSL/network blocked in sandbox |
| **Pest** | `^3.0` (`composer.json`) | `^3.0` | Compatible; `vendor/` not installed in sandbox |
