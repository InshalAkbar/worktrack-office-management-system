<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    protected $fillable = [
        'employee_id', 'month', 'base_salary', 'working_days', 'present_days', 'absent_days',
        'overtime_hours', 'overtime_pay', 'deductions', 'final_amount', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    // "2026-11" -> "November 2026"
    public function getMonthLabelAttribute(): string
    {
        return Carbon::parse($this->month.'-01')->format('F Y');
    }
}
