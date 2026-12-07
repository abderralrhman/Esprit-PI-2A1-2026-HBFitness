# HB FITNESS — User & Workout Modules

A PHP and MySQL fitness application with member authentication, user administration, workout plans, and exercise management.

## MVC Structure

- `Controllers/` — authentication, user, role, and workout request handling
- `Models/` — user, role, workout plan, and exercise entities
- `Views/` — front office, back office, shared layouts, and assets
- `config/database.php` — MySQL connection and workout table setup

Run the project through XAMPP at `http://localhost/Esprit-PI-2A1-2026-HBFitness/`. The app uses the `hbfitess_db` MySQL database by default. Database settings can be provided through `HBFITESS_DB_HOST`, `HBFITESS_DB_NAME`, `HBFITESS_DB_USER`, and `HBFITESS_DB_PASS`.
