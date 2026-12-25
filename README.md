# HRMS

Human Resource Management System built with Laravel 13, MySQL, Blade and Bootstrap 5.
Built as an SDLC project at Webskitters Academy.

**Status:** Phase 1 (authentication and access control) and Phase 2 (organisation and employees) complete. Attendance, attendance corrections and audit logging are built. Leave is in progress: employees can apply and view their requests; review and cancel are pending. Payroll is planned.

## Features

- Session login and logout, with rate limiting (5 attempts per minute)
- Forgot and reset password (expiring, single-use tokens)
- Role-based access control: 4 roles, permission checks on routes and views
- Forced password change on first login
- Create user: HR or Super Admin creates an account, and a temporary password is sent by email
- Departments and designations: create, list, edit
- Employees: create from an existing user account, list, edit, with auto-generated employee codes (`EMP0001` format)
- Offboarding: HR or Super Admin offboards an employee from the employees list (modal); the account is deactivated and the leaving date recorded. A deactivated user is logged out on their next request.
- Attendance: check-in and check-out from the topbar clock, with late arrival and half-day rules
- My attendance: paginated list of your own records, with a correction request form
- Attendance corrections: managers (own department) and HR approve or reject requests; nobody can review their own
- Leave: apply for leave and view your own requests, with yearly balances per leave type (Casual, Sick, Earned)
- Audit log: creates and updates on users, employees, attendance and corrections are recorded
- Tests (PHPUnit, in-memory SQLite): 119 tests, 588 assertions

## Tech stack

Laravel 13, PHP 8.4, MySQL, Blade, Bootstrap 5 (Vite + Sass)

## Setup

```bash
git clone https://github.com/notSinhaSid/HRMS_SDLC_project.git
cd HRMS_SDLC_project
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database, then set `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`.

```bash
php artisan migrate --seed
npm run dev
php artisan serve
```

Open http://localhost:8000 and log in with the Super Admin credentials from your `.env`.

New employees get leave balances automatically. For employees created before the leave module, or at the start of a new financial year, run:

```bash
php artisan leave:create-balances        # current financial year
php artisan leave:create-balances 2027   # a specific starting year
```

It is safe to run more than once.

## Environment

| Key | Purpose |
|---|---|
| `DB_*` | MySQL connection |
| `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` | First Super Admin account, used by the seeder |
| `MAIL_MAILER` | `log` writes emails to `storage/logs/laravel.log` (useful locally) |
| `ATTENDANCE_*` | Optional overrides for office hours, late grace, half-day cutoff and timezone (see `config/attendance.php`) |

The Super Admin credentials are only used when the account does not exist yet.
Use a strong password in production.

## Roles and permissions

| Role | Can create | Permissions |
|---|---|---|
| Super Admin | HR, Manager, Employee | Everything (bypasses permission checks) |
| HR | Manager, Employee | All `employee`, `department`, `designation`, `attendance.correction` and `leave.request` permissions, including reviewing corrections from every department |
| Manager | none | `attendance.correction.view`, `attendance.correction.update` (own department), all `leave.request` permissions |
| Employee | none | `leave.request.view`, `leave.request.apply`, `leave.request.cancel` |

The leave review and cancel permissions are assigned, but those screens are not built yet.

Offboarding uses `employee.update`. HR cannot offboard a Super Admin or their own record.

## Attendance rules

Times are stored in UTC and shown in IST (`Asia/Kolkata`). Office hours start at 09:00.

| Rule | Result |
|---|---|
| Check-in after 09:15 | Late |
| Check-in at or after 13:00 | Half day |
| Check-out before 13:00 | Half day |

Approving a correction recalculates status, late arrival and worked minutes.

## Leave rules

The financial year runs from April to March.

| Leave type | Days per year |
|---|---|
| Casual | 12 |
| Sick | 10 |
| Earned | 15 |

- Every calendar day in the range counts, including weekends.
- A request is rejected if it is longer than the remaining balance, or if there is no balance for the year.
- Dates cannot overlap your own pending or approved request. Dates from a rejected request can be used again.
- Past dates are allowed, but only within the current financial year. A request cannot cross 31 March.
- Applying does not change the balance. Days will be deducted on approval.

## Tests

```bash
npm run build
php artisan test
```

Tests use in-memory SQLite and never touch the `hrms` database.

## Known limits

**Attendance**
- IST only. A check-out after midnight finds no record for that day.
- No office-hours limit: check-in and corrections are accepted at any time of day, and a very early check-in counts as on time.
- Correction requests do not block future times.
- Corrections cannot cross midnight.
- Worked minutes include lunch. There is no minimum-hours rule: leaving at or after 13:00 counts as present.
- Records created before the status rules existed may show no late flag or worked minutes until corrected.
- An approved correction writes two audit entries for the attendance record.

**Review**
- Super Admin has no employee record, so cannot use attendance or review corrections.
- A request from HR needs a second HR user to review it.
- A manager also sees pending requests from other managers in the same department.

**Leave**
- Requests stay pending: approve, reject and cancel are not built yet.
- No half days, holiday calendar, supporting documents or editing of a request.
- Super Admin has no employee record, so cannot apply for leave.

**General**
- Reactivating an offboarded employee is not in the UI yet (Tinker or SQL only).
- A future leaving date still deactivates the account immediately (no scheduled deactivation).
- Audit entries are not recorded for deletes, and there is no audit viewer yet.
- The payroll module is not built yet.
