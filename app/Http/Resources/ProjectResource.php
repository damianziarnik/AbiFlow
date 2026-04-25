<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ProjectStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,

            // Enum fields with full context for frontend rendering
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],

            'deadline'      => $this->deadline?->toDateString(),
            'deadline_human'=> $this->deadline?->diffForHumans(),
            'is_overdue'    => $this->deadline?->isPast() && $this->status !== ProjectStatus::Completed,

            // Owner info
            'owner' => new UserResource($this->whenLoaded('owner')),

            // Task statistics – available when loaded via withCount
            'tasks_stats' => [
                'total'       => $this->tasks_count        ?? 0,
                'todo'        => $this->tasks_todo_count        ?? 0,
                'in_progress' => $this->tasks_in_progress_count ?? 0,
                'done'        => $this->tasks_done_count        ?? 0,
            ],

            // Optional full tasks list
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),

            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}

