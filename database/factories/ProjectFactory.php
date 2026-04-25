<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'owner_id'    => User::factory(),
            'name'        => $this->faker->sentence(3, true),
            'description' => $this->faker->paragraph(),
            'status'      => $this->faker->randomElement(ProjectStatus::cases())->value,
            'deadline'    => $this->faker->optional()->dateTimeBetween('now', '+6 months')?->format('Y-m-d'),
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => ProjectStatus::Active->value]);
    }
}

