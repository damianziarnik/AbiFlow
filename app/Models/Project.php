<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    /** Default attribute values matching database defaults */
    protected $attributes = [
        'status' => 'active',
    ];

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'status',
        'deadline',
    ];

    protected $casts = [
        'status'   => ProjectStatus::class,
        'deadline' => 'date',
    ];

    /** Relationship: project owner */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Relationship: project tasks */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Scope: filter by status */
    public function scopeByStatus(Builder $query, ProjectStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    /** Scope: filter active projects */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Active->value);
    }

    /** Get tasks statistics for widget */
    public function getTasksStatsAttribute(): array
    {
        $tasks = $this->tasks()->withTrashed(false)->get();

        return [
            'total'       => $tasks->count(),
            'todo'        => $tasks->where('status', 'todo')->count(),
            'in_progress' => $tasks->where('status', 'in_progress')->count(),
            'in_review'   => $tasks->where('status', 'in_review')->count(),
            'done'        => $tasks->where('status', 'done')->count(),
            'cancelled'   => $tasks->where('status', 'cancelled')->count(),
            'overdue'     => $tasks->filter(
                fn(Task $task) => $task->due_date
                    && $task->due_date->isPast()
                    && $task->status->value !== 'done'
                    && $task->status->value !== 'cancelled'
            )->count(),
        ];
    }
}


