<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement(['admin', 'instructor', 'student']);
        return [
            'name' => $name,
            'display_name' => ucfirst($name),
            'description' => $this->faker->sentence(),
            'permissions' => [],
        ];
    }
}


