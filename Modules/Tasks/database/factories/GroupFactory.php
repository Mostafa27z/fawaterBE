<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
class GroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Tasks\Models\Group::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true) . " Group";

        return [
            'name' => $name,
            'corporate_id' => User::factory(['role' => 'corporate']),
            'created_by' => User::factory(),
            'description' => $this->faker->sentence(),
        ];
    }
}

