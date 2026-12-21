# FitPulse

FitPulse is a full-stack workout-tracking web application for recording workouts, browsing exercises, setting fitness goals, and managing users with role-based access control.

## Features

- User registration, login, and JWT-based authentication (HS256)
- Role-based access control (RBAC) separating standard **User** and **Admin** permissions
- Full CRUD for workouts, exercises, workout logs, and fitness goals
- Admin user management panel (including role updates and password resets)
- External exercise search integration
- Interactive frontend powered by AJAX connected to the REST API
- Structured HTTP request and error logging (`backend/logs/`)
- OpenAPI / Swagger API documentation (`backend/swagger/openapi.json`)

## Technology

- **Frontend:** HTML, CSS, JavaScript (AJAX), jQuery, and Bootstrap 5
- **Backend:** PHP 8.2, FlightPHP REST API, PDO, and Firebase JWT (HS256)
- **Database:** MySQL / MariaDB
- **API Documentation:** Swagger / OpenAPI (`backend/swagger/openapi.json`)
- **Local Development:** XAMPP (Apache + MySQL)

## Milestone 4 Status

The backend REST API, DAO/service layers, JWT authentication, RBAC middleware, logging, and OpenAPI specification are complete and connected to the frontend views. Automatic API port fallback is included so requests route to Apache even if the frontend is opened via a dev server port.

## Run Locally

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Import [`backend/database/fitpulse.sql`](backend/database/fitpulse.sql) through phpMyAdmin.
3. Copy `backend/config/config.example.php` to `backend/config/config.php` and enter your local database credentials and JWT secret settings.
4. Ensure Composer dependencies are installed (run `composer install` in the project root if `vendor/` is missing).
5. Open `http://localhost/nidaldozo/frontend/` in your browser.

**Import warning:** The SQL dump drops and recreates the FitPulse tables before inserting sample records. Back up any data you want to keep before importing.

## API Documentation

The OpenAPI specification is located at [`backend/swagger/openapi.json`](backend/swagger/openapi.json) and documents the available endpoints, request/response schemas, and JWT Bearer authentication requirements.

## Database

The database contains `users`, `workouts`, `exercises`, `workout_logs`, and `goals`. Goals may optionally be linked to an exercise. The schema and sample data are in [`backend/database/fitpulse.sql`](backend/database/fitpulse.sql); see the [ERD](docs/ERD.png) for the relationships.
