<?php

namespace Database\Factories;

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'billing_type' => BillingType::Hourly,
            'fixed_budget' => null,
            'hourly_rate' => fake()->randomFloat(2, 40, 120),
            'status' => ProjectStatus::Draft,
        ];
    }

    /**
     * Indicate that the project is billed hourly.
     */
    public function hourly(): static
    {
        return $this->state(fn (array $attributes) => [
            'billing_type' => BillingType::Hourly,
            'fixed_budget' => null,
            'hourly_rate' => fake()->randomFloat(2, 40, 120),
        ]);
    }

    /**
     * Indicate that the project is billed at a fixed price.
     */
    public function fixed(): static
    {
        return $this->state(fn (array $attributes) => [
            'billing_type' => BillingType::Fixed,
            'fixed_budget' => fake()->randomFloat(2, 1000, 10000),
            'hourly_rate' => null,
        ]);
    }

    /**
     * Indicate that the project is awaiting invoicing.
     */
    public function forInvoicing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::ForInvoicing,
        ]);
    }
}
