<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Task;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Task-specific repository contract.
 * Extends base interface with task domain operations (Interface Segregation).
 */
interface TaskRepositoryInterface extends RepositoryInterface
{
    /** Get paginated tasks for a given project */
    public function allForProject(int $projectId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /** Find task with all its relations loaded */
    public function findWithRelations(int $id): Task;

    /** Get paginated tasks assigned to a specific user */
    public function allAssignedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /** Get count grouped by status for dashboard widget */
    public function countByStatus(int $projectId): array;
}

