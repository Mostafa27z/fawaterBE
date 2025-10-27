<?php

namespace Modules\Invoices\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Invoices\Models\InvoiceLayout;

class InvoiceLayoutSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $layouts = [
            [
                'name' => 'Classic',
                'template' => 'classic',
                'preview_image' => 'layouts/classic.png',
                'style' => [
                    'background' => '#ffffff',
                    'color' => '#2c3e50',
                    'font_family' => 'Arial, sans-serif',
                    'accent_color' => '#2980b9',
                ],
                'is_default' => true,
            ],
            [
                'name' => 'Modern',
                'template' => 'modern',
                'preview_image' => 'layouts/modern.png',
                'style' => [
                    'background' => '#f7f9fa',
                    'color' => '#222',
                    'font_family' => 'Poppins, sans-serif',
                    'accent_color' => '#16a085',
                ],
                'is_default' => false,
            ],
            [
                'name' => 'Minimal',
                'template' => 'minimal',
                'preview_image' => 'layouts/minimal.png',
                'style' => [
                    'background' => '#ffffff',
                    'color' => '#000000',
                    'font_family' => 'Roboto, sans-serif',
                    'accent_color' => '#8e44ad',
                ],
                'is_default' => false,
            ],
        ];

        foreach ($layouts as $layout) {
            InvoiceLayout::updateOrCreate(
                ['name' => $layout['name']],
                $layout
            );
        }

        $this->command->info('✅ Invoice layouts seeded successfully!');
    }
}
