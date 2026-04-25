<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    /** Default attribute values matching database defaults */
    protected $attributes = [
        'status'       => 'todo',
        'priority'     => 'medium',
        'logged_hours' => 0,
    ];

    protected $fillable = [
        'project_id',
        'assigned_to',
        'created_by',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'estimated_hours',
        'logged_hours',
    ];

    protected $casts = [
        'status'           => TaskStatus::class,
        'priority'         => TaskPriority::class,
        'due_date'         => 'date',
        'estimated_hours'  => 'integer',
        'logged_hours'     => 'integer',
    ];

    /** Relationship: parent project */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Relationship: user assigned to task */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Relationship: user who created the task */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Relationship: task comments */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Scope: filter by status */
    public function scopeByStatus(Builder $query, TaskStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    /** Scope: filter by priority */
    public function scopeByPriority(Builder $query, TaskPriority $priority): Builder
    {
        return $query->where('priority', $priority->value);
    }

    /** Scope: filter overdue tasks */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->whereNotIn('status', ['done', 'cancelled']);
    }

    /** Scope: filter assigned to specific user */
    public function scopeAssignedTo(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to', $userId);
    }

    /** Check if task is overdue */
    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isPast()
            && $this->status !== TaskStatus::Done
            && $this->status !== TaskStatus::Cancelled;
    }

    /** Get completion percentage based on logged vs estimated hours */
    public function getCompletionPercentageAttribute(): int|null
    {
        if ($this->estimated_hours === null || $this->estimated_hours === 0) {
            return null;
        }

        return (int) min(100, round(($this->logged_hours / $this->estimated_hours) * 100));
    }
}


