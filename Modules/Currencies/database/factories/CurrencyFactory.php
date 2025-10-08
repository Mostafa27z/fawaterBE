<?php

namespace Modules\Currencies\Database\Factories;

use Modules\Currencies\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

class CurrencyFactory extends Factory
{
    protected $model = Currency::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->currencyCode,
            'code' => strtoupper($this->faker->unique()->currencyCode),
            'symbol' => $this->faker->randomElement(['$', '€', '£', '¥', '₹']),
            'symbol_position' => $this->faker->randomElement(['before', 'after']),
            'exchange_rate' => $this->faker->randomFloat(4, 0.1, 200), // relative to USD
            'is_default' => false,
            'is_active' => true,
            'decimal_places' => 2,
        ];
    }
}
