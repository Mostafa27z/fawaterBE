<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Tasks\Models\Task;
use App\Models\User;
class TaskAssignmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Tasks\Models\TaskAssignment::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        
        return [
            'task_id' => Task::inRandomOrder()->first()?->id,
            'user_id' => User::factory(['role' => 'moderator']),
            'assigned_by' => User::factory(['role' => 'corporate']),

        ];
    }
}

