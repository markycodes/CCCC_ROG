# CCCC ROG

A Laravel gradebook for the GED 1009 “Life and Works of Rizal” class. It includes a course dashboard, instructor sign-in, student roster, attendance register, assessment score entry, and weighted grade reports.

The Workbook sheets area provides blank pages for all nine worksheets: Student Names, Attendance Record, Performance Tasks, Written Works, Major Exams, Grading Sheet (MIDTERM), ROG MIDTERM Grade, Grading Sheet FINALS, and ROG FINAL Grade.

## Local setup

Requirements: PHP 8.3+, Composer, Node.js, and a local MySQL/MariaDB server.

```powershell
composer install
npm.cmd install --ignore-scripts
npm.cmd run build
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS gradebook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate
php artisan gradebook:create-admin
php artisan serve
```

Open `http://127.0.0.1:8000` and sign in with the administrator account created by the command. On a fresh database, migrations create the schema without adding accounts, courses, students, assessments, or scores. No default account or password is seeded. Admins create teacher, program-head, and registrar accounts. A teacher may optionally be assigned to a program head when the teacher account is created; admins can also change or clear that assignment later and add courses to existing teacher accounts. Program heads can review only their assigned teachers, while registrars can review all teachers. Both roles have read-only access. Teachers manage their own gradebooks, and admin accounts remain provisioned with `php artisan gradebook:create-admin`. To load the supplied workbook data later, run `php artisan db:seed`. For development, run `npm.cmd run dev` in a second terminal to rebuild frontend assets as they change.

The database seeder loads 42 synthetic demo students and 500 synthetic assessment scores while preserving the supplied workbook's course structure and assessment definitions. No real student identities or scores are included. Attendance is not prefilled because the workbook has no dated attendance entries. The demo roster and scores are in `database/seeders/data/gradebook.json`; run `php artisan db:seed` to load them again.

## Cloudflare Turnstile

Turnstile is disabled by default. To enable the login challenge, create a Turnstile widget in Cloudflare and set these values in `.env`:

```dotenv
CLOUDFLARE_TURNSTILE_ENABLED=true
CLOUDFLARE_TURNSTILE_SITE_KEY=your-site-key
CLOUDFLARE_TURNSTILE_SECRET_KEY=your-secret-key
```

The login endpoint verifies each token with Cloudflare and checks its login action and hostname. If Turnstile is enabled without both keys, the login request raises an explicit configuration exception; verification failures do not allow sign-in. Keep the secret key out of source control.

## Password reset email

Forgot-password requests use Laravel's password broker for expiring, throttled reset tokens and send the reset email through PHPMailer over SMTP. Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` in `.env` using your mail provider's settings. Set both SMTP authentication values or leave both empty only when your relay allows unauthenticated delivery. Keep mail credentials out of source control. Reset links expire after 60 minutes.

## Grade calculation

- Midterm: written works 30%, performance tasks 30%, major exam 40%.
- Final pre-final grade: written works 30%, performance tasks 30%, major exam 15%, final output 25%.
- Final grade: pre-final grade 60% + midterm grade 40%.
- Each component uses the workbook conversion `50 + (earned points / possible points × 50)`.
- Blank scores count as zero in the grade calculation, matching the spreadsheet’s sum-based formulas. Blank score fields remain visibly empty until entered.
- Grade-point and letter equivalents use the ranges on the workbook’s ROG sheets, applying them to the rounded whole-number grade.

Student, attendance, and assessment updates are saved to the configured Laravel database. Protect the instructor credentials and database before deploying this grade data outside a trusted local environment.
