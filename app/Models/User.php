<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// In Worktrack, a "User" is an employee. Admin, Manager and Employee are just different roles.
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'employee_code', 'role', 'department_id', 'manager_id',
        'designation', 'phone', 'address', 'gender', 'date_of_birth', 'joining_date',
        'base_salary', 'overtime_rate', 'photo', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',   // password is hashed automatically when saved
            'date_of_birth' => 'date',
            'joining_date'  => 'date',
            'base_salary'   => 'decimal:2',
            'overtime_rate' => 'decimal:2',
        ];
    }

    // ---------- Relationships ----------

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // The manager (team lead) of this employee
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    // People who report to this user
    public function teamMembers(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    // Tasks given TO this user
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    // Tasks created BY this user
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'employee_id');
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(Salary::class, 'employee_id');
    }

    // ---------- Role helpers ----------

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    // Each role has its own dashboard route (used for role-based redirect after login)
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin'   => 'admin.dashboard',
            'manager' => 'manager.dashboard',
            default   => 'employee.dashboard',
        };
    }

    // ---------- Display helpers ----------

    // Photo URL, or null if the user has no photo
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }

    // "Ali Khan" -> "AK" (shown when there is no photo)
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $letters;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
