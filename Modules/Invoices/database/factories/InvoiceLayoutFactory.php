<?php

namespace Modules\Invoices\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Invoices\Models\InvoiceLayout;

class InvoiceLayoutFactory extends Factory
{
    protected $model = InvoiceLayout::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->word . ' Layout',
            'template' => 'default', // or random from ['default', 'modern', 'classic']
            'preview_image' => null,
            'style' => [
                'color' => $this->faker->safeHexColor(),
                'font' => 'Arial',
                'logo' => null,
            ],
            'is_default' => false,
        ];
    }
}
