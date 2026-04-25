<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this->id,
            'title' => $this->title,
            'description' => $this->description,

            // Enum fields with full context for frontend rendering
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'priority' => [
                'value'  => $this->priority->value,
                'label'  => $this->priority->label(),
                'color'  => $this->priority->color(),
                'weight' => $this->priority->weight(),
            ],

            'due_date'       => $this->due_date?->toDateString(),
            'due_date_human' => $this->due_date?->diffForHumans(),
            'is_overdue'     => $this->is_overdue,

            'estimated_hours'      => $this->estimated_hours,
            'logged_hours'         => $this->logged_hours,
            'completion_percentage'=> $this->completion_percentage,

            // Relation resources
            'project'  => new ProjectResource($this->whenLoaded('project')),
            'assignee' => new UserResource($this->whenLoaded('assignee')),
            'creator'  => new UserResource($this->whenLoaded('creator')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),

            // Aggregated counters
            'comments_count' => $this->when(
                isset($this->comments_count),
                $this->comments_count
            ),

            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}

