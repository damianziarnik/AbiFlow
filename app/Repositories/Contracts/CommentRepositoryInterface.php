<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Comment-specific repository contract.
 * Extends base interface with comment domain operations (Interface Segregation).
 */
interface CommentRepositoryInterface extends RepositoryInterface
{
    /** Get paginated comments for a specific task */
    public function allForTask(int $taskId, int $perPage = 20): LengthAwarePaginator;
}

