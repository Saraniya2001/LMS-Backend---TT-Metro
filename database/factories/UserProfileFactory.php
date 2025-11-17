<?php

namespace Database\Factories;

use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
{
    protected $model = UserProfile::class;

    public function definition(): array
    {
        return [
            'bio' => $this->faker->paragraph(),
            'avatar' => $this->faker->imageUrl(256, 256, 'people'),
            'phone' => $this->faker->phoneNumber(),
            'address' => $this->faker->address(),
            'social_links' => [
                'twitter' => 'https://x.com/'.$this->faker->userName(),
            ],
        ];
    }
}


