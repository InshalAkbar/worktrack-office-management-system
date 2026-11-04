<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id', 'date', 'check_in', 'check_out', 'status', 'working_hours', 'overtime_hours',
    ];

    protected function casts(): array
    {
        return [
            'date'           => 'date',
            'working_hours'  => 'float',
            'overtime_hours' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'Present'  => 'bg-success-subtle text-success-emphasis',
            'Late'     => 'bg-warning-subtle text-warning-emphasis',
            'Half Day' => 'bg-info-subtle text-info-emphasis',
            default    => 'bg-danger-subtle text-danger-emphasis',
        };
    }
}
