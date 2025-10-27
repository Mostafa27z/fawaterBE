<?php

namespace Modules\Invoices\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Invoices\Models\Invoice;
use Modules\Currencies\Models\Currency;
use App\Models\User;
use Modules\Corporate\Models\Client;
use Illuminate\Support\Str;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 50, 500);
        $tax = round($subtotal * 0.15, 2);
        $total = round($subtotal + $tax, 2);

        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'currency_id' => Currency::factory(),
            'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
            'client_name' => $this->faker->name(),
            'client_email' => $this->faker->safeEmail(),
            'client_address' => $this->faker->address(),
            'items' => [
                ['name' => 'Service A', 'qty' => 2, 'price' => 50],
                ['name' => 'Service B', 'qty' => 1, 'price' => 100],
            ],
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'custom_fields' => ['note' => $this->faker->sentence()],
            'style' => ['color' => '#3490dc', 'template' => 'default'],
        ];
    }
}
