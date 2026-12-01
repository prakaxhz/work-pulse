# WorkPulse

WorkPulse is a workforce and event management application built with **Laravel 13**, **Inertia.js v3**, **React 19**, **TypeScript**, and **Tailwind CSS v4**. It provides a token-authenticated REST API alongside an Inertia React web interface.

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13, Laravel Sanctum, Laravel Fortify
- **Frontend:** React 19, Inertia.js v3, TypeScript, Tailwind CSS v4, Vite+ (`vp`), Laravel Wayfinder
- **Quality & Testing:** Pest 4, Laravel Pint, Larastan / PHPStan (level 7), `vp check`, `tsc --noEmit`

- PHP 8.3+ (with required Laravel extensions such as `pdo_sqlite` / `pdo_mysql`, `mbstring`, `openssl`)
- Composer 2
- Node.js 22+ and npm

## Getting Started

1. **Clone and run initial setup:**

    ```bash
    composer setup
    ```

    This installs PHP and Node dependencies, creates `.env` from `.env.example` (if missing), generates the application key, runs database migrations, and builds frontend assets.

2. **Configure your environment:**

    Update `.env` as needed (database connection, `APP_TIMEZONE`, mail settings, and `QUEUE_CONNECTION`).

3. **Seed roles and the default admin user:**

    ```bash
    php artisan db:seed
    ```

    This runs `RoleSeeder` and `AdminSeeder`, creating the default admin account:
    - **Email:** `admin@workpulse.com`
    - **Password:** `Admin@123`

4. **Start the development environment:**

    ```bash
    composer dev
    ```

    For background emails and scheduled event publishing, also run the queue worker and scheduler:

    ```bash
    php artisan queue:work
    php artisan schedule:work
    ```

## Scripts & Quality Checks

```bash
# Run all CI checks (frontend format/lint, TypeScript, Pint, PHPStan, Pest)
composer ci:check

# Frontend formatting, linting, and type-checking
npm run check
npm run check:fix
npm run types:check

# PHP formatting and static analysis
composer lint
composer lint:check
composer types:check

# Run tests
php artisan test
```
