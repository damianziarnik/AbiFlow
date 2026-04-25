<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TaskCollection extends ResourceCollection
{
    public $collects = TaskResource::class;

    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
        ];
    }

    /** Append metadata useful for building task table + kanban components */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'filters_available' => [
                    'status'   => \App\Enums\TaskStatus::options(),
                    'priority' => \App\Enums\TaskPriority::options(),
                ],
                'columns' => [
                    ['key' => 'title',       'label' => 'Task',       'sortable' => true],
                    ['key' => 'status',      'label' => 'Status',     'sortable' => true],
                    ['key' => 'priority',    'label' => 'Priority',   'sortable' => true],
                    ['key' => 'assignee',    'label' => 'Assignee',   'sortable' => false],
                    ['key' => 'due_date',    'label' => 'Due Date',   'sortable' => true],
                    ['key' => 'comments_count', 'label' => 'Comments', 'sortable' => false],
                    ['key' => 'created_at',  'label' => 'Created',   'sortable' => true],
                ],
            ],
        ];
    }
}

