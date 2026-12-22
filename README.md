# CarbonCheck — Household Carbon Footprint Calculator

A Laravel 12 web app that estimates a household's yearly CO₂ emissions, inspired by the
[US EPA Carbon Footprint Calculator](https://www.epa.gov/ghgemissions/carbon-footprint-calculator).

**Flow:** Landing → choose categories (household energy, transport, shopping & waste) → fill in details
→ results → recommendations → start over. Past results are listed on the History page.

## Requirements

- PHP 8.2+ and Composer
- MySQL / MariaDB (e.g. XAMPP — create the database in phpMyAdmin)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

1. In phpMyAdmin create a database called `carbon_calculator` (collation `utf8mb4_unicode_ci`).
2. Check the `DB_*` values in `.env` (XAMPP default: user `root`, empty password).
3. Run:

```bash
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000.

## Tests

```bash
php artisan test
```

Tests use an in-memory SQLite database, so they never touch your MySQL data.

## Tech stack

| Layer | Technology | Version |
|---|---|---|
| Language | PHP | 8.2+ (developed on 8.3) |
| Web framework | Laravel | 12 (12.72) |
| Database | MySQL / MariaDB (via XAMPP) | utf8mb4 |
| Test database | SQLite (in-memory) | bundled with PHP |
| Templating | Laravel Blade | part of Laravel |
| Styling | Hand-written CSS (`public/css/app.css`) | no build step |
| Client-side JavaScript | None | — |
| Dependency manager | Composer | 2.x |
| Testing | PHPUnit | 11.5 |
| Code style | Laravel Pint | 1.32 |
| Dev server | `php artisan serve` | — |

CarbonCheck is a **server-rendered, monolithic MVC web application**. Every page is built as HTML on
the server, and no JavaScript runs in the browser. Because there is no frontend build (no Vite,
Tailwind or Node.js), the app stays small and can use a strict Content Security Policy.

### Laravel features used

- **Routing** (`routes/web.php`) with `whereUuid` constraints on the result routes.
- **Controller** (`CalculatorController`) for each step of the flow, with the `CarbonCalculator`
  service supplied through **dependency injection**.
- **Server-side validation** (`$request->validate()`) with type and min/max rules for every input.
- **Eloquent ORM** (`Calculation` model) with UUID primary keys (`HasUuids`) and JSON attribute casts.
- **Migrations** that keep the database schema in version control.
- **Blade** templates with a shared layout and reusable components (`<x-field>`, `<x-rating-scale>`).
- **Middleware**: the built-in `throttle` middleware for rate limiting, plus a custom `SecurityHeaders` middleware.
- **Encrypted cookies** (signed with `APP_KEY`) for anonymous ownership of results.
- **Database-backed sessions and cache**, so no Redis or other extra service is needed.

### Libraries (Composer)

| Package | Type | Purpose |
|---|---|---|
| `laravel/framework` | runtime | The framework. It includes Symfony components, the Illuminate database layer, Blade, validation and encryption |
| `laravel/tinker` | runtime | Interactive REPL (`php artisan tinker`) |
| `phpunit/phpunit` | dev | Unit and feature tests |
| `mockery/mockery` | dev | Mock objects for tests |
| `fakerphp/faker` | dev | Fake test data |
| `nunomaduro/collision` | dev | Readable error output in the terminal |
| `laravel/pint` | dev | Code style fixer (Laravel / PSR-12 style) |
| `laravel/pail` | dev | Shows the application log live in the terminal |
| `laravel/sail` | dev | Optional Docker dev environment, installed by default but not used |

## Architecture

```
Browser ──HTTP──▶ routes/web.php ──▶ Middleware (cookies, CSRF, throttle, SecurityHeaders)
                                       │
                                       ▼
                         CalculatorController
                          │            │
              validate input      CarbonCalculator service
                          │        (emission factors + formulas)
                          ▼            │
                 Calculation model ◀───┘
                  (Eloquent ORM)
                          │
                          ▼
                    MySQL database ──▶ Blade view ──HTML──▶ Browser
```

| Part | File | Responsibility |
|------|------|----------------|
| Emission factors, formulas, ratings, recommendations | `app/Services/CarbonCalculator.php` | Business logic only, with no HTTP or database code, so it is easy to unit test |
| Pages, validation, ownership check | `app/Http/Controllers/CalculatorController.php` | HTTP handling |
| Routes | `routes/web.php` | URL → controller mapping |
| Model | `app/Models/Calculation.php` | Data persistence |
| Database table | `database/migrations/*_create_calculations_table.php` | Schema |
| Views / styling | `resources/views/`, `public/css/app.css` | Presentation |
| Security headers | `app/Http/Middleware/SecurityHeaders.php` | CSP and other headers |

### Pages

1. **Landing** `/`
2. **Choose categories** `/calculator`: household energy, transport, shopping & waste
3. **Details** `/calculator/form`: only the chosen sections are shown
4. **Results** `/results/{uuid}`: yearly total, emissions per person, comparison with the world average (4.7 t), rating gauge, breakdown by category
5. **Recommendations** `/results/{uuid}/recommendations`: tips sorted by kg CO₂e saved
6. **History** `/history`
7. **About** `/about`: background, calculation method, rating scale, privacy and limitations

### Data model

One application table, `calculations`:

| Column | Type | Description |
|---|---|---|
| `id` | UUID (PK) | Result ID used in the URL; can't be guessed |
| `visitor_id` | UUID (indexed) | Anonymous owner, read from an encrypted cookie |
| `household_size` | tiny unsigned int | Number of people in the household |
| `inputs` | JSON | Validated form answers |
| `breakdown` | JSON | kg CO₂e per year for each category |
| `total_kg` | decimal(12,2) | Household total, kg CO₂e per year |
| `created_at`, `updated_at` | timestamp | Laravel timestamps |

Storing the inputs and breakdown as JSON means new questions can be added without changing the schema.

## Calculation method

Results are **kg CO₂e per year for the whole household**. Monthly and weekly inputs are multiplied
to a year (×12, ×52). The emission factors are rounded public averages.

### Country-specific factors

The user picks a country on the form: **Indonesia**, **United Kingdom**, **United States** or
**Other country** (world averages). The country sets these factors and the national average shown on the results page:

| Factor | Indonesia | United Kingdom | United States | Other (world) |
|---|---|---|---|---|
| Electricity (kg / kWh) | 0.68 (Ember 2023) | 0.207 (DEFRA 2023) | 0.373 (EPA eGRID 2022) | 0.475 (IEA) |
| Diesel (kg / L) | 1.74 (Biosolar B35: only the 65% fossil part counts) | 2.68 | 2.68 | 2.68 |
| Motorbike (kg / km) | 0.058 (110–150 cc bike at ~40 km/L) | 0.114 (DEFRA) | 0.114 | 0.114 |
| National average (t CO₂ / person / yr) | 2.6 | 4.4 | 14.3 | 4.7 (world) |

### Shared factors

| Activity | Factor | Source |
|---|---|---|
| Natural gas | 2.02 kg / m³ | UK DEFRA 2023 |
| LPG | 2.94 kg / kg | UK DEFRA 2023 |
| Petrol | 2.31 kg / L, × 100/95 for non-CO₂ gases (diesel too) | US EPA |
| Bus / train | 0.105 / 0.035 kg / passenger-km | UK DEFRA 2023 |
| Flights | 90 kg / passenger flight hour | rounded average |
| Clothing / electronics | 15 kg / item, 100 kg / device | rounded averages |
| Waste | 314 kg / person / year, minus recycling savings | US EPA |

**Rating bands (per person per year):** Low < 2 t (in line with the Paris Agreement targets) ·
Moderate 2–4.7 t (below the world average) · High 4.7–10 t · Very high > 10 t.

To add a country, add an entry to `CarbonCalculator::COUNTRIES`. The form, validation and About page pick it up automatically.
Results saved without a country use the "Other (world)" factors.

## Security

| Measure | How it is done |
|---|---|
| Anonymous ownership, no login | Each browser gets a random UUID in an **encrypted, HttpOnly** cookie. Only that browser can see its results and history; anyone else gets a **404**. Clearing cookies starts a fresh history. |
| Unguessable URLs | Result IDs are UUIDs, not sequential numbers |
| Input validation | Every field is validated on the server with min/max limits |
| XSS | Blade `{{ }}` escapes all output, and the CSP blocks all scripts (`script-src 'none'`) |
| CSRF | All forms use `@csrf` tokens |
| Spam / abuse | The calculation form is rate-limited to 20 submissions per minute |
| Clickjacking | `X-Frame-Options: DENY`, `frame-ancestors 'none'` |
| MIME sniffing / referrer leaks | `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` |
| SQL injection | All queries go through Eloquent, which uses parameter binding |
| Secrets | `.env` (with `APP_KEY` and DB password) is git-ignored. For production set `APP_ENV=production` and `APP_DEBUG=false` |

## Testing

- **Unit tests** (`tests/Unit/CarbonCalculatorTest.php`): check the formulas and rating bands against hand-calculated values.
- **Feature tests** (`tests/Feature/CalculatorFlowTest.php`): run the full HTTP flow, check that invalid
  input is rejected and that other visitors can't see a result.
- A unit test checks the electricity, diesel and motorbike numbers for each country, and a feature test rejects an unknown country.
- They run on in-memory SQLite with `RefreshDatabase`. Current result: **8 tests, 57 assertions, all passing**.

## Limitations

- Only electricity, diesel, motorbike and the national average change by country. Transit, flights, shopping and
  waste use the same UK/US-based factors everywhere.
- The Indonesian diesel and motorbike factors are derived estimates (fuel blend and typical bike fuel economy), not official figures.
- Times are shown in UTC.
- Accounts are optional; without one, history is tied to one browser's cookie.

## References

- Laravel 12 documentation: https://laravel.com/docs/12.x
- PHP documentation: https://www.php.net/docs.php
- MySQL documentation: https://dev.mysql.com/doc/
- PHPUnit documentation: https://docs.phpunit.de/
- XAMPP: https://www.apachefriends.org/
- US EPA Carbon Footprint Calculator: https://www.epa.gov/ghgemissions/carbon-footprint-calculator
- US EPA eGRID: https://www.epa.gov/egrid
- Ember, Indonesia electricity data: https://ember-energy.org/countries-and-regions/indonesia/
- Our World in Data, CO₂ per capita: https://ourworldindata.org/co2-emissions
- UK Government GHG Conversion Factors 2023 (DEFRA): https://www.gov.uk/government/publications/greenhouse-gas-reporting-conversion-factors-2023
- IEA Emissions Factors: https://www.iea.org/data-and-statistics/data-product/emissions-factors-2024
- OWASP Secure Headers Project: https://owasp.org/www-project-secure-headers/
