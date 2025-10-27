<?php

namespace Modules\Tasks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition()
    {
        $startDate = $this->faker->dateTimeBetween('-1 week', 'now');
        $dueDate = $this->faker->dateTimeBetween('now', '+1 week');

        return [
            'title'        => $this->faker->sentence(3),
            'description'  => $this->faker->paragraph(),
            'assigned_to'  => User::inRandomOrder()->first()?->id,
            'created_by'   => User::inRandomOrder()->first()?->id,
            'corporate_id' => User::inRandomOrder()->first()?->id, // or Corporate model if exists
            'status'       => $this->faker->randomElement(['pending', 'in_progress', 'completed']),
            'priority_id'  => TaskPriority::inRandomOrder()->first()?->id, // ensure priorities are seeded
            'visibility'   => $this->faker->randomElement(['corporate', 'group', 'private']),
            'start_date'   => $startDate,
            'due_date'     => $dueDate,
            'completed_at' => null,
            'parent_id'    => null, // set in child task factory if needed
        ];
    }

    /**
     * Mark task as completed.
     */
    public function completed()
    {
        return $this->state(function () {
            return [
                'status'       => 'completed',
                'completed_at' => now(),
            ];
        });
    }

    /**
     * Create a subtask.
     */
    public function withParent(Task $parent)
    {
        return $this->state(function () use ($parent) {
            return [
                'parent_id' => $parent->id,
                'corporate_id' => $parent->corporate_id,
                'created_by' => $parent->created_by,
            ];
        });
    }
}
