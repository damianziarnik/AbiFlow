<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProjectCollection extends ResourceCollection
{
    public $collects = ProjectResource::class;

    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
        ];
    }

    /** Append metadata useful for building table + widget components */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'filters_available' => [
                    'status' => \App\Enums\ProjectStatus::options(),
                ],
                'columns' => [
                    ['key' => 'name',        'label' => 'Project Name', 'sortable' => true],
                    ['key' => 'status',      'label' => 'Status',       'sortable' => true],
                    ['key' => 'owner',       'label' => 'Owner',        'sortable' => false],
                    ['key' => 'tasks_stats', 'label' => 'Tasks',        'sortable' => false],
                    ['key' => 'deadline',    'label' => 'Deadline',     'sortable' => true],
                    ['key' => 'created_at',  'label' => 'Created',      'sortable' => true],
                ],
            ],
        ];
    }
}

