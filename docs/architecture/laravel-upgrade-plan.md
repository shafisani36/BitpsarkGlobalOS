# Laravel & PHP Compatibility Upgrade Plan

**Date:** 2026-12-18  
**Current Baseline:** Laravel 11 (`^11.0`), PHP 8.2.12 (host) / `php:8.2-fpm-alpine` (Docker), GitHub Actions PHP `8.2`

## 1. Dependency Compatibility Matrix

| Package | Current Constraint | Laravel 12 (PHP 8.2–8.4) | Laravel 13 (PHP 8.3–8.5) |
| :--- | :--- | :--- | :--- |
| `php` | `^8.2` | `^8.2` (Compatible with current host `8.2.12`) | `^8.3` / `^8.4` (**Blocked** on host `8.2.12`) |
| `laravel/framework` | `^11.0` | `^12.0` | `^13.0` |
| `laravel/sanctum` | `^4.0` | `^4.0` | `^4.x` / `^5.0` (verify release at upgrade time) |
| `league/flysystem-aws-s3-v3` | `^3.28` | `^3.28` | `^3.28` |
| `pestphp/pest` | `^3.0` | `^3.0` | `^3.0` / `^4.0` |
| `larastan/larastan` | `^2.9` | `^3.0` | `^3.x` |
| `laravel/pint` | `^1.18` | `^1.20` | `^1.21` |

## 2. Recommended Upgrade Path

1. **Recommended Now (PHP 8.2.12):** Stay on **Laravel 11 (`^11.0`)** or perform an intermediate upgrade to **Laravel 12 (`^12.0`)** with `larastan/larastan: ^3.0` once `composer install` is available.
2. **Target Production Runtime (PHP 8.4):** Upgrade Docker (`php:8.4-fpm-alpine`) and CI (`php-version: "8.4"`) first, run full Pest + Larastan + Pint suites, and then upgrade to **Laravel 13 (`^13.0`)**.
3. **Rollback Plan:** Pin `composer.lock` and Docker image tags before each upgrade step; revert `composer.json` + `composer.lock` and Docker tag if any integration or security test fails.
