<?php

namespace Modules\Invoices\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Invoices\Models\Quote;
use Modules\Currencies\Models\Currency;
use Modules\Corporate\Models\Client;
use App\Models\User;
use Illuminate\Support\Str;
class QuoteFactory extends Factory
{
    protected $model = Quote::class;

    

public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'client_id' => Client::factory(),
        'currency_id' => Currency::factory(),
        'quote_number' => 'QTE-' . now()->format('YmdHis') . '-' . Str::random(4),
        'client_name' => $this->faker->name,
        'client_email' => $this->faker->safeEmail,
        'client_address' => $this->faker->address,
        'items' => [['name' => 'Test Item', 'qty' => 2, 'price' => 100]],
        'subtotal' => 200,
        'tax' => 30,
        'total' => 230,
    ];
}

}
