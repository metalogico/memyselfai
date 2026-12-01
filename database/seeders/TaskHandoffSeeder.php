<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\TaskHandoff;
use Illuminate\Database\Seeder;
use RuntimeException;

class TaskHandoffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Handoff demo data can only be loaded in the local environment.');
        }

        TaskHandoff::factory()
            ->for(Task::factory()->state([
                'name' => 'Review the revised itinerary',
                'description' => 'Check the itinerary against the updated opening hours.',
                'assignee' => 'me',
                'status' => 'in_review',
            ]))
            ->create([
                'summary' => 'Updated the schedule and added a backup activity to the itinerary.',
            ]);
    }
}
