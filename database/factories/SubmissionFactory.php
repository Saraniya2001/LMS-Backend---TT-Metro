<?php

namespace Database\Factories;

use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    public function definition(): array
    {
        $isLate = $this->faker->boolean(15);
        return [
            'content' => $this->faker->boolean(60) ? $this->faker->paragraph() : null,
            'file_path' => $this->faker->boolean(40) ? '/uploads/submissions/'.$this->faker->uuid().'.pdf' : null,
            'file_name' => $this->faker->boolean(40) ? $this->faker->words(3, true).'.pdf' : null,
            'file_size' => $this->faker->boolean(40) ? $this->faker->numberBetween(10_000, 2_000_000) : null,
            'grade' => $this->faker->optional()->randomFloat(2, 0, 100),
            'feedback' => $this->faker->optional()->sentence(),
            'is_late' => $isLate,
            'submitted_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'graded_at' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}


