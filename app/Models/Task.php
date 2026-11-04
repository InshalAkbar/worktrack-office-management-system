<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const PRIORITIES = ['Low', 'Medium', 'High'];
    public const STATUSES   = ['Pending', 'In Progress', 'Waiting for Approval', 'Completed'];

    protected $fillable = [
        'title', 'description', 'assigned_to', 'assigned_by', 'deadline', 'priority',
        'status', 'completed_at', 'approved_by', 'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'deadline'     => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // ---------- Relationships ----------

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->latest();
    }

    // ---------- Query scope: which tasks can this user see? ----------
    //  Admin    -> all tasks
    //  Manager  -> tasks he created, tasks of his team, and tasks given to him
    //  Employee -> only his own tasks
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isManager()) {
            $teamIds = $user->teamMembers()->pluck('id');

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->where('assigned_by', $user->id)
                  ->orWhere('assigned_to', $user->id)
                  ->orWhereIn('assigned_to', $teamIds);
            });
        }

        return $query->where('assigned_to', $user->id);
    }

    // ---------- Helpers ----------

    // A task is overdue when the deadline passed and it is not completed yet
    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'Completed' && $this->deadline->isPast();
    }

    // Bootstrap colour class for the status badge
    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'Pending'              => 'bg-secondary-subtle text-secondary-emphasis',
            'In Progress'          => 'bg-primary-subtle text-primary-emphasis',
            'Waiting for Approval' => 'bg-warning-subtle text-warning-emphasis',
            'Completed'            => 'bg-success-subtle text-success-emphasis',
            default                => 'bg-light text-dark',
        };
    }

    // Bootstrap colour class for the priority badge
    public function getPriorityClassAttribute(): string
    {
        return match ($this->priority) {
            'High'   => 'bg-danger-subtle text-danger-emphasis',
            'Medium' => 'bg-info-subtle text-info-emphasis',
            default  => 'bg-light text-secondary',
        };
    }
}
