# WorkTrack — Office & Employee Management System

A comprehensive web-based office and employee management system built with **Laravel**. It streamlines daily operations with Kanban task management, attendance tracking, payroll processing, and role-based access control (Admin, Manager, Employee).

## ✨ Key Features
- **Kanban Task Board** — Create, assign, and track tasks across workflow stages in real time.
- **Employee & Department Management** — Manage employee profiles, roles, and department structures.
- **Attendance Tracking** — Monitor daily check-ins, check-outs, and attendance records.
- **Salary & Payroll Processing** — Automated salary calculation and payroll record management.
- **Role-Based Access Control (RBAC)** — Dedicated permissions for Admin, Manager, and Employee accounts.

## 🛠 Tech Stack
- **Backend:** PHP, Laravel
- **Database:** MySQL
- **Frontend:** Blade, Bootstrap, JavaScript, jQuery

## 💻 Local Setup
```bash
git clone [https://github.com/InshalAkbar/worktrack-office-management-system.git](https://github.com/InshalAkbar/worktrack-office-management-system.git)
cd worktrack-office-management-system

composer install
cp .env.example .env
php artisan key:generate

# Update DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env
php artisan migrate --seed
php artisan serve
