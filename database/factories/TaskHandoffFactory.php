<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskHandoff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskHandoff>
 */
class TaskHandoffFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory()->state(['assignee' => 'me', 'status' => 'in_review']),
            'summary' => fake()->sentence(),
            'outcome' => TaskHandoff::Pending,
        ];
    }
}
