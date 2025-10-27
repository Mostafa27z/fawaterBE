<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TaskPriorityFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Tasks\Models\TaskPriority::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $level = $this->faker->unique()->numberBetween(1, 50);
        $name = $this->faker->words(2, true) . " Priority " . $level;
        return [
            'name' => $name,
            'level' => $level,
        ];
    }
}

