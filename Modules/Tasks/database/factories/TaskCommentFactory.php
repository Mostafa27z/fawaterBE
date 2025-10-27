<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Tasks\Models\Task;
use App\Models\User;
class TaskCommentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Tasks\Models\TaskComment::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::inRandomOrder()->first()?->id,
            'user_id' => User::factory(),
            'comment' => $this->faker->paragraph(),
        ];
    }
}

