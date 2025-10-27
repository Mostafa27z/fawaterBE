<?php

namespace Modules\Corporate\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Corporate\Models\Product;
use App\Models\User;
use Modules\Currencies\Models\Currency;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'name'         => $this->faker->words(3, true),
            'price'        => $this->faker->randomFloat(2, 10, 1000),
            'image'        => 'products/default.png', // or null if not needed
            'corporate_id' => User::factory(),        // Creates user automatically
            'currency_id'  => Currency::factory(),    // Creates currency automatically
        ];
    }
}
