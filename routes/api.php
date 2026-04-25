<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Team Task API Routes
|--------------------------------------------------------------------------
| All routes are prefixed with /api (configured in bootstrap/app.php).
| Resources are nested for a clear RESTful hierarchy:
|   projects -> tasks -> comments
*/

// Projects CRUD
Route::apiResource('projects', ProjectController::class);

// Tasks nested under projects
Route::prefix('projects/{project}')->group(function (): void {
    Route::apiResource('tasks', TaskController::class);

    // Extra widget endpoint – returns status counts for dashboard
    Route::get('tasks/widget/status', [TaskController::class, 'statusWidget'])
        ->name('tasks.widget.status');
});

// Comments nested under tasks
Route::prefix('tasks/{task}')->group(function (): void {
    Route::apiResource('comments', CommentController::class);
});

