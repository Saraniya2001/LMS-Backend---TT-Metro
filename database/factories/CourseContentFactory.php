<?php

namespace Database\Factories;

use App\Models\CourseContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseContent>
 */
class CourseContentFactory extends Factory
{
    protected $model = CourseContent::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['document', 'video', 'link', 'text', 'image']);
        $mime = $this->faker->optional()->mimeType();
        return [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->optional()->sentence(),
            'type' => $type,
            'file_path' => in_array($type, ['document', 'image']) ? '/media/'.$this->faker->uuid() : null,
            'file_size' => $this->faker->optional()->numberBetween(1000, 5_000_000),
            'file_type' => $mime ? substr($mime, 0, 50) : null,
            'content' => $type === 'text' ? $this->faker->paragraph(4) : null,
            'url' => $type === 'link' ? $this->faker->url() : null,
            'order' => $this->faker->numberBetween(0, 20),
            'is_published' => $this->faker->boolean(80),
            'published_at' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}


