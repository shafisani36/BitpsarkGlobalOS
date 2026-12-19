# Phase 3 — Environment Compatibility Matrix

| Component | Configured | Host Runtime | Compatibility |
| :--- | :--- | :--- | :--- |
| **PHP** | `^8.4` (`composer.json`, `php:8.4-fpm-alpine` in Docker, `8.4` in CI) | `8.2.12` (`C:\xampp\php\php.exe`) | Docker/CI use PHP 8.4; host CLI requires PHP 8.4 upgrade or running inside Docker |
| **Laravel** | `^13.0` (`composer.json`) | Not installed (`vendor/` missing) | Configured for Laravel 13 on PHP 8.4 |
| **PostgreSQL** | `16.6-alpine` (Docker Compose) | Not running in sandbox | Compatible |
| **Redis** | `7.4.1-alpine` (Docker Compose) | Not running in sandbox | Compatible |
| **Composer** | `2.10.3` | `2.10.3` | Compatible |
| **Pest / Larastan / Pint** | `pest ^3.0`, `larastan ^3.0`, `pint ^1.21` | Not installed (`vendor/` missing) | Configured for PHP 8.4 / Laravel 13 |
