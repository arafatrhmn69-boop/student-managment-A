# Meridian Institute — Student Management System

The original HTML5 / CSS3 / Bootstrap 5 / Vanilla JS front end, converted into a
dynamic **Core PHP (OOP + PDO) + SQLite3** application. The UI, CSS and JavaScript
are the originals, untouched; every number, table and chart on every page now
comes from the database.

## Quick start

Requirements: **PHP 8.0 or newer** (developed and tested on 8.3) with
`pdo_sqlite`, `fileinfo`, `mbstring` and `gd` (`php -m` should list them).
No Composer, no build step, no other language.

```bash
php -S localhost:8080          # from the project root (any Apache / Nginx vhost works too)
```

Then open:

| Page | URL | What it is |
| --- | --- | --- |
| Public home page | `http://localhost:8080/index.php` | Notices, programmes and institution stats, live from SQLite |
| Student & teacher portal | `http://localhost:8080/portal.php` | Real session login for both roles |
| Admin console | `http://localhost:8080/admin.php` | Separate, scope-protected registrar's console |

On the **first request** `config/Database.php` creates `database/database.sqlite`,
builds all tables (`config/schema.php`) and loads the demo data (`config/seed.php`)
with `password_hash()`ed credentials. Nothing has to be imported by hand.

To start over, delete the `database/` folder (and `uploads/` for photographs) and
reload a page.

## Demo logins

| Role | Identifier | Secret | Notes |
| --- | --- | --- | --- |
| **Admin** | `registrar@meridian.edu` | `admin123` | Scope *Registrar* — every module |
| Admin | `accounts@meridian.edu` | `admin123` | Scope *Accounts* — dashboard + fees |
| Admin | `exams@meridian.edu` | `admin123` | Scope *Examination cell* — dashboard + results |
| **Teacher** | `MIT-T-042` | `demo123` | Dr. Nandita Sen, Computer Science |
| **Student** | `MIT/24/1187` | `demo123` | Aarav Deshpande, B.Tech CSE, Semester 5, CSE-A |

The demo values are defined once in `config/config.php`
(`DEMO_ADMIN_PASSWORD`, `DEMO_TEACHER_PIN`, `DEMO_STUDENT_PIN`) and are used only
while the database is being created. They are pre-filled on the sign-in screens.

## Folder structure

```
.
├── index.php                  Public home page (notices, courses, stats, JSON feed)
├── portal.php                 Student / teacher portal — controller
├── admin.php                  Admin console — controller (login, scopes, all CRUD)
├── assets/
│   ├── css/style.css          Original stylesheet
│   └── js/script.js           Original script (theme, search, chips, counters, print)
├── config/
│   ├── config.php             Paths, session policy, upload limits, demo credentials
│   ├── bootstrap.php          Autoloader, error handling, opens the database
│   ├── Database.php           OOP SQLite3 connection; creates + seeds on first run
│   ├── schema.php             CREATE TABLE statements (12 tables)
│   └── seed.php               Demo data, generated relative to the install date
├── classes/                   One class per table / concern, PDO prepared statements
│   ├── Model.php              Base CRUD + identifier whitelisting
│   ├── Auth.php               Sessions, CSRF, throttling, roles and admin scopes
│   ├── Session.php            Session start / flash messages / lifetime
│   ├── Validator.php          Reusable validation rules
│   ├── Admin.php              Administrator accounts
│   ├── Student.php            Students, roster, photo, enrolment rules
│   ├── Teacher.php            Faculty, subject allocation, teaching load
│   ├── Course.php             Programmes
│   ├── Subject.php            Subjects (theory + internal must total 100)
│   ├── Routine.php            Weekly timetable, clash detection
│   ├── Attendance.php         Daily sheets, exceptions, summaries
│   ├── Result.php             Marks, grading, publishing, marksheets
│   ├── Fee.php                Invoices, payments, receipts
│   ├── Notice.php             Circulars for the home page and both portals
│   ├── Setting.php            Institution profile (key/value)
│   ├── Stats.php              Dashboard KPIs, charts, activity feed
│   └── Upload.php             Validated student photographs
├── includes/
│   ├── helpers.php            Escaping, formatting, chips, request helpers
│   ├── portal_login.php       Student / teacher sign-in screen
│   ├── portal_dashboard.php   Teacher and student dashboards
│   ├── admin_login.php        Admin sign-in screen
│   ├── admin_shell.php        Console layout (sidebar, top bar, modals, script)
│   ├── admin_forms.php        Modal form templates for every module
│   └── admin/                 One view per console module
│       ├── dashboard.php      ├── students.php    ├── teachers.php
│       ├── courses.php        ├── attendance.php  ├── results.php
│       ├── routines.php       ├── fees.php        ├── notices.php
│       └── settings.php
├── database/                  Created at runtime: database.sqlite + app.log (git-ignored)
├── uploads/students/          Created at runtime: student photographs (git-ignored)
└── student-management-max(A)/ The original static HTML pages kept for reference
```

## Database

SQLite, one file, foreign keys enforced on every connection. Twelve tables:
`admins`, `teachers`, `courses`, `subjects`, `students`, `attendance`, `results`,
`fees`, `notices`, `routines`, plus `settings` (institution profile) and
`login_attempts` (sign-in throttling).

Seed contents: 3 admins, 9 teachers, 6 programmes, 19 subjects, 22 students,
45 timetable periods, about six months of attendance, one examination with
results, 117 fee invoices and 8 notices.

## What is dynamic

* **Home page** — notice board (auto-refreshes every 30 s through
  `index.php?feed=notices`), programme cards and institution statistics.
* **Teacher portal** — daily attendance sheets and exam marks are written to
  SQLite; the weekly routine is drawn from the timetable.
* **Student portal** — profile, printable ID card, attendance history and
  percentage, marksheet with grades, fee ledger with instant payment and
  receipts, and live notices.
* **Admin console** — dashboard KPIs and Chart.js charts, then full CRUD for
  students (with photo upload), teachers, programmes, subjects, attendance,
  results, fees, notices and the timetable, plus institution settings. Every
  change is visible on the home page and in both portals immediately.

## Security notes

* All SQL goes through PDO prepared statements; table and column names are
  whitelisted before they are interpolated.
* Every value printed in HTML is escaped with `e()`; JSON handed to JavaScript is
  encoded with `json_attr()` / `json_encode()` hex flags.
* Every POST — sign-in included — carries a session-bound CSRF token.
* Passwords and PINs are stored with `password_hash()`; sign-in is rate-limited
  per IP and answers with the same work for unknown and known accounts.
* Sessions use strict mode, `HttpOnly`, `SameSite=Lax` and `Secure` on HTTPS;
  the session id is regenerated on login.
* Photographs are checked by real MIME type, capped at 2 MB and stored under a
  random name.
* Admin accounts are limited by scope, and a teacher or student session can
  never open `admin.php`.
