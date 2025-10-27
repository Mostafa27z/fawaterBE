<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\Group;

use Modules\Tasks\Models\TaskGroup;

class TaskGroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = TaskGroup::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::inRandomOrder()->first()?->id,
            'group_id' => Group::inRandomOrder()->first()?->id,

        ];
    }
}

