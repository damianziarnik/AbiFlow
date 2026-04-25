<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Project-specific repository contract.
 * Extends base interface with project domain operations (Interface Segregation).
 */
interface ProjectRepositoryInterface extends RepositoryInterface
{
    /** Get paginated projects with tasks statistics aggregated */
    public function allWithStats(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /** Find project with its tasks and members loaded */
    public function findWithRelations(int $id): Project;

    /** Get projects owned by a specific user */
    public function findByOwner(int $ownerId, int $perPage = 15): LengthAwarePaginator;
}

