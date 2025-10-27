<?php

namespace Modules\Corporate\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Corporate\Models\Client;
use App\Models\User;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'name'         => $this->faker->name(),
            'email'        => $this->faker->unique()->safeEmail(),
            'phone'        => $this->faker->phoneNumber(),
            'address'      => $this->faker->address(),
            'corporate_id' => User::factory(),
            'added_by'     => User::factory(),
            'active'       => $this->faker->boolean(90),
        ];
    }
}
