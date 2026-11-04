<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// We reuse Laravel's "users" table as the employee table and add office columns.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->unique();
            $table->string('role')->default('employee');           // admin | manager | employee
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete(); // who is my team lead
            $table->string('designation')->nullable();             // job title e.g. CEO, Developer
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('joining_date')->nullable();
            $table->decimal('base_salary', 12, 2)->default(0);     // monthly salary package
            $table->decimal('overtime_rate', 10, 2)->default(0);   // pay per overtime hour
            $table->string('photo')->nullable();
            $table->string('status')->default('active');           // active | inactive
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['manager_id']);
            $table->dropColumn([
                'employee_code', 'role', 'department_id', 'manager_id', 'designation', 'phone',
                'address', 'gender', 'date_of_birth', 'joining_date', 'base_salary',
                'overtime_rate', 'photo', 'status',
            ]);
        });
    }
};
