<?php

namespace Database\Factories;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement(['enrolled', 'completed', 'dropped', 'failed']);
        return [
            'status' => $status,
            'enrolled_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'completed_at' => $status === 'completed' ? $this->faker->dateTimeBetween('-6 months', 'now') : null,
            'final_grade' => $status === 'completed' ? $this->faker->randomFloat(2, 60, 100) : null,
        ];
    }
}


