# FitPulse

FitPulse is a single-page fitness tracker for managing workouts, recording
workout logs, browsing exercises, and setting personal goals. It supports
regular user and administrator roles.

## Technology stack

- Frontend: HTML, CSS, JavaScript, jQuery, and Bootstrap 5
- Backend: PHP with FlightPHP REST routes and PDO
- Database: MySQL/MariaDB
- Local development: XAMPP

## Local setup

1. Install XAMPP and Composer, then start Apache and MySQL.
2. From the repository root, install the PHP dependencies:

   ```powershell
   composer install
   ```

3. Import [`backend/database/fitpulse.sql`](backend/database/fitpulse.sql)
   through phpMyAdmin. **The SQL dump drops and recreates the FitPulse tables**;
   back up any data you want to keep before importing.
4. Copy `backend/config/config.example.php` to
   `backend/config/config.php`. The development defaults use database `fitpulse`,
   host `localhost`, user `root`, and an empty password; adjust them in your
   untracked `config.php` or set the corresponding environment variables.
5. Open `http://localhost/nidaldozo/frontend/`.

The backend API is under `http://localhost/nidaldozo/backend/`. The frontend
API base URL has one deployment setting in
[`frontend/js/services/api.js`](frontend/js/services/api.js).

## Production environment

Set these variables in the hosting environment (the app does not load a `.env`
file):

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | Set to `production` to require production configuration |
| `DB_HOST` | MySQL hostname |
| `DB_PORT` | MySQL port, usually `3306` |
| `DB_NAME` | Database name |
| `DB_USER` | Database user |
| `DB_PASS` | Database password |
| `JWT_SECRET` | At least 32 random bytes for signing; never use the development fallback |
| `CORS_ORIGIN` | Exact frontend origin, such as `https://fitpulse.example.com` |
| `JWT_ISSUER` | Optional JWT issuer; defaults to `fitpulse-api` |
| `JWT_TTL` | Optional token lifetime in seconds; defaults to `3600` |

`CORS_ORIGIN` may contain comma-separated exact origins when more than one
frontend origin is needed. Do not include URL paths or a trailing slash. In
production, missing required database, JWT, or CORS settings cause configuration
to fail rather than silently using local defaults.

The backend `.htaccess` sends non-file/non-directory API paths to FlightPHP's
`index.php`; Apache must have `mod_rewrite` enabled and allow `.htaccess`
overrides. CORS allows the configured origin, authorization/content headers,
and the API's GET, POST, PUT, PATCH, DELETE, and OPTIONS methods.

## Live demo

**Frontend:** https://nidaldozo-production.up.railway.app/frontend/  
**Backend API:** https://nidaldozo-production.up.railway.app/backend/index.php

## Test accounts

| Role | Email | Password |
| user | `amar@fitpulse.com` | `<12345678>` |
| admin | `nidalnidal@gmail.com` | `<12345678>` |

| Regular user (seeded) | `amar@fitpulse.com` | `<set/verify in DB>` |
| Administrator (seeded) | `admin@fitpulse.com` | `<set/verify in DB>` |

## Milestone 5 architecture and validation

The frontend follows MVC separation: views and UI handlers call resource
services, and only the shared API client/service layer performs backend
requests. Backend routes dispatch to services, and services validate input
before DAO database access. Forms provide HTML and inline client-side
validation; backend services enforce matching required fields, formats, length
limits, numeric ranges, dates, and role values and return JSON errors for invalid
requests.

The schema and seed data are in
[`backend/database/fitpulse.sql`](backend/database/fitpulse.sql); see the
[ERD](docs/ERD.png) for entity relationships.

(https://nidaldozo-production.up.railway.app/frontend/)