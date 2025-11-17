<?php

namespace Database\Factories;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'type' => $this->faker->randomElement(['system', 'assignment', 'grade', 'announcement']),
            'title' => $this->faker->sentence(5),
            'message' => $this->faker->paragraph(),
            'link' => $this->faker->optional()->url(),
            'related_id' => $this->faker->optional()->randomNumber(),
            'is_read' => $this->faker->boolean(30),
            'read_at' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}


