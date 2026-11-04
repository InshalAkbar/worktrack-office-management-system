<div align="center">

# Worktrack

**Office / HR management system built with Laravel, MySQL and Bootstrap 5**

Employees, tasks with manager approval, attendance, overtime, automatic salary calculation, reports and a modern dashboard.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![jQuery](https://img.shields.io/badge/jQuery-3.7-0769AD?logo=jquery&logoColor=white)

</div>

---

## Screenshots

> Add your screenshots in `docs/screenshots/` and link them here.

| Admin dashboard | Kanban task board |
|---|---|
| `docs/screenshots/dashboard.png` | `docs/screenshots/board.png` |

---

## Features

### Three roles, three dashboards

| | Admin (CEO / HR) | Manager | Employee |
|---|:-:|:-:|:-:|
| Manage employees and departments | yes | view team | - |
| Create and assign tasks | yes | yes (own team) | - |
| Approve / reject finished tasks | yes | yes | - |
| Update own task status, comment, upload files | yes | yes | yes |
| Check in / check out | yes | yes | yes |
| Monthly attendance sheet | everyone | own team | - |
| Calculate and pay salaries | yes | - | - |
| Reports | yes | - | - |
| See own salary slips | yes | yes | yes |

### Highlights

- **Task workflow:** `Pending -> In Progress -> Waiting for Approval -> Completed`. Only a manager can complete a task.
- **Assign one task to many employees** (each person gets an independent copy with its own status).
- **Drag and drop Kanban board** with AJAX (employees move cards, managers approve by dropping a card in *Completed*).
- **Live deadline countdown** and `OVERDUE` tags.
- **Attendance rules in one config file:** late after grace time, half day, weekends, overtime after standard hours.
- **Automatic salary:** `net = base - (absent days x per-day pay) + (overtime hours x overtime rate)`, printable payslip.
- **Dashboards with charts** (Chart.js) and animated counters.
- **Command palette** (`Ctrl + K`), dark mode, notification bell, confetti, live earnings ticker, password strength meter.
- DataTables on every list, SweetAlert confirmations, responsive sidebar layout.

---

## Tech stack

Laravel 12 (works the same on 11) - PHP 8.2+ - MySQL - Blade - Bootstrap 5 - jQuery - DataTables - Chart.js - AOS - SweetAlert2.
Front-end libraries are loaded from CDN, so no `npm run build` is needed.

---

## Getting started

```bash
git clone <your-repo-url> worktrack
cd worktrack

composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database called `worktrack`, check the `DB_*` values in `.env`, then:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Open <http://127.0.0.1:8000>.

### Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Admin / CEO | `admin@worktrack.com` |
| HR (Admin) | `hr@worktrack.com` |
| Manager | `manager@worktrack.com` |
| Employee | `employee@worktrack.com` |

The seeder creates 5 departments, 10 users, one month of attendance, last month's salaries and sample tasks.
Tip: the demo employee *Ali Raza* has not checked in today, so you can try Check In with him.

---

## How it works (project structure)

```
app/
  Http/Controllers/    Dashboard, Employee, Department, Task, TaskComment, Attendance, Salary, Report, Profile
  Http/Middleware/     RoleMiddleware        -> ->middleware('role:admin,manager')
  Models/              User, Department, Task, TaskComment, Attendance, Salary
  Services/            AttendanceService     -> how attendance is counted (sheet, reports, salary)
                       PayrollService        -> salary formula
config/worktrack.php   Office rules (start time, late grace, overtime hours, weekends, currency)
database/              Migrations + demo seeder
resources/views/       Blade views (layouts, dashboards, employees, tasks, attendance, salaries, reports)
public/css|js          worktrack.css, worktrack.js (all custom front-end logic)
```

Key ideas:

1. **Role-based access** - `RoleMiddleware` protects routes, and `Task::scopeVisibleTo()` makes each role query only the tasks it may see.
2. **Single source of truth** - attendance and salary rules live in two service classes, so the monthly sheet, the reports and payroll can never disagree.
3. **One task row per assignee** - simple status tracking and approval for each employee.
4. **Progressive JavaScript** - everything works with normal forms; the Kanban board only adds AJAX on top (the same controller methods answer JSON when asked).

### Database

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS : has
    USERS ||--o{ USERS : manages
    USERS ||--o{ TASKS : "assigned_to"
    USERS ||--o{ TASKS : "assigned_by"
    TASKS ||--o{ TASK_COMMENTS : has
    USERS ||--o{ ATTENDANCES : has
    USERS ||--o{ SALARIES : receives
```

---

## Roadmap ideas

Leave management, email notifications, salary bonuses and tax slabs, export to PDF/Excel, REST API.

## License

Open source under the MIT license.
