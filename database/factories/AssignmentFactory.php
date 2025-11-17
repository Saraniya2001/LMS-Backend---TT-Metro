<?php

namespace Database\Factories;

use App\Models\Assignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'due_date' => $this->faker->dateTimeBetween('+1 day', '+2 months'),
            'total_points' => 100,
            'allow_late' => $this->faker->boolean(30),
            'late_penalty' => $this->faker->numberBetween(0, 20),
            'submission_type' => $this->faker->randomElement(['file', 'text', 'both']),
            'max_file_size' => 10,
            'is_published' => true,
        ];
    }
}


