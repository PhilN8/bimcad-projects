<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimesheetEntry>
 */
class TimesheetEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'date_worked' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'hours' => fake()->randomFloat(2, 0.5, 8),
            'description' => fake()->sentence(),
        ];
    }
}
