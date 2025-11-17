<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->bothify('CS###')),
            'name' => $this->faker->catchPhrase(),
            'description' => $this->faker->paragraph(),
            'credits' => $this->faker->randomElement([2,3,4]),
            'status' => 'active',
            'thumbnail' => $this->faker->imageUrl(640, 360, 'education'),
        ];
    }
}


