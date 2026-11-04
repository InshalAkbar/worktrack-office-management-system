<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Home page: logged in -> own dashboard, otherwise -> login
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->dashboardRoute())
        : redirect()->route('login');
});

require __DIR__.'/auth.php';

// Everything below needs login
Route::middleware('auth')->group(function () {

    // ---------- Dashboards (one per role) ----------
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->middleware('role:admin')->name('admin.dashboard');
    Route::get('/manager/dashboard', [DashboardController::class, 'manager'])->middleware('role:manager')->name('manager.dashboard');
    Route::get('/employee/dashboard', [DashboardController::class, 'employee'])->middleware('role:employee')->name('employee.dashboard');

    // ---------- My profile ----------
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // ---------- Admin only ----------
    Route::middleware('role:admin')->group(function () {
        // Employee create / edit / delete  (declared BEFORE employees/{employee})
        Route::resource('employees', EmployeeController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

        Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/salaries', [SalaryController::class, 'index'])->name('salaries.index');
        Route::post('/salaries/generate', [SalaryController::class, 'generate'])->name('salaries.generate');
        Route::post('/salaries/{salary}/pay', [SalaryController::class, 'pay'])->name('salaries.pay');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    // ---------- Admin + Manager ----------
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');

        Route::get('/attendance/sheet', [AttendanceController::class, 'sheet'])->name('attendance.sheet');

        // Task management (declared BEFORE tasks/{id})
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{id}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{id}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::post('/tasks/{id}/approve', [TaskController::class, 'approve'])->name('tasks.approve');
        Route::post('/tasks/{id}/reject', [TaskController::class, 'reject'])->name('tasks.reject');
    });

    // ---------- Everyone (each role sees only its own data) ----------
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{id}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('/tasks/{id}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::post('/tasks/{id}/comments', [TaskCommentController::class, 'store'])->name('tasks.comments.store');

    Route::get('/attendance', [AttendanceController::class, 'my'])->name('attendance.my');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');

    Route::get('/my-salary', [SalaryController::class, 'mine'])->name('salaries.mine');
    Route::get('/salaries/{salary}/payslip', [SalaryController::class, 'payslip'])->name('salaries.payslip');
});
