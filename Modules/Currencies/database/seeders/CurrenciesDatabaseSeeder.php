<?php

namespace Modules\Currencies\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Currencies\Models\Currency;

class CurrenciesDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['name' => 'US Dollar', 'code' => 'USD', 'symbol' => '$', 'symbol_position' => 'before', 'exchange_rate' => 1, 'is_default' => true, 'is_active' => true, 'decimal_places' => 2],
            ['name' => 'Euro', 'code' => 'EUR', 'symbol' => '€', 'symbol_position' => 'before', 'exchange_rate' => 1.05, 'is_default' => false, 'is_active' => true, 'decimal_places' => 2],
            ['name' => 'British Pound', 'code' => 'GBP', 'symbol' => '£', 'symbol_position' => 'before', 'exchange_rate' => 1.22, 'is_default' => false, 'is_active' => true, 'decimal_places' => 2],
            ['name' => 'Japanese Yen', 'code' => 'JPY', 'symbol' => '¥', 'symbol_position' => 'before', 'exchange_rate' => 0.0072, 'is_default' => false, 'is_active' => true, 'decimal_places' => 0],
            ['name' => 'Indian Rupee', 'code' => 'INR', 'symbol' => '₹', 'symbol_position' => 'before', 'exchange_rate' => 0.012, 'is_default' => false, 'is_active' => true, 'decimal_places' => 2],
        ];

        foreach ($currencies as $currency) {
            Currency::create($currency);
        }
    }
}
