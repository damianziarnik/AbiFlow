<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'project_id'      => Project::factory(),
            'created_by'      => User::factory(),
            'assigned_to'     => $this->faker->optional()->randomElement(User::pluck('id')->toArray()),
            'title'           => $this->faker->sentence(5, true),
            'description'     => $this->faker->optional()->paragraph(),
            'status'          => $this->faker->randomElement(TaskStatus::cases())->value,
            'priority'        => $this->faker->randomElement(TaskPriority::cases())->value,
            'due_date'        => $this->faker->optional()->dateTimeBetween('now', '+3 months')?->format('Y-m-d'),
            'estimated_hours' => $this->faker->optional()->numberBetween(1, 80),
            'logged_hours'    => $this->faker->numberBetween(0, 40),
        ];
    }
}

