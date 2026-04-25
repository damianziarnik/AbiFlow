<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Create demo users
        $users = User::factory(5)->create();

        User::factory()->create([
            'name'  => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Create demo projects with tasks and comments
        Project::factory(3)
            ->recycle($users)
            ->create()
            ->each(function (Project $project) use ($users): void {
                Task::factory(5)
                    ->recycle($users)
                    ->create(['project_id' => $project->id])
                    ->each(function (Task $task) use ($users): void {
                        Comment::factory(3)
                            ->recycle($users)
                            ->create(['task_id' => $task->id]);
                    });
            });
    }
}


