<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Invoices\Models\InvoiceLayout;

class InvoiceLayoutSeeder extends Seeder
{
    public function run(): void
    {
        // Professional Blue Theme
        $professionalStyle = [
            'container' => [
                'max-width' => '800px',
                'margin' => '0 auto',
                'padding' => '40px',
                'background-color' => '#ffffff',
                'box-shadow' => '0 4px 6px rgba(0, 0, 0, 0.1)'
            ],
            'header' => [
                'font-family' => "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif",
                'font-size' => '28px',
                'font-weight' => '700',
                'color' => '#1a365d',
                'background' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'color' => '#ffffff',
                'text-align' => 'center',
                'padding' => '30px 20px',
                'border-radius' => '8px 8px 0 0',
                'margin-bottom' => '30px'
            ],
            'body' => [
                'font-family' => "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif",
                'font-size' => '15px',
                'color' => '#2d3748',
                'line-height' => '1.6',
                'padding' => '0 20px'
            ],
            'table' => [
                'border' => 'none',
                'width' => '100%',
                'border-collapse' => 'collapse',
                'margin-top' => '25px',
                'box-shadow' => '0 2px 4px rgba(0, 0, 0, 0.05)'
            ],
            'tableHeader' => [
                'background-color' => '#4c51bf',
                'color' => '#ffffff',
                'font-weight' => '600',
                'text-align' => 'left',
                'padding' => '14px 12px',
                'font-size' => '14px',
                'text-transform' => 'uppercase',
                'letter-spacing' => '0.5px'
            ],
            'tableCell' => [
                'border-bottom' => '1px solid #e2e8f0',
                'padding' => '14px 12px',
                'font-size' => '14px',
                'color' => '#4a5568'
            ],
            'footer' => [
                'font-size' => '13px',
                'text-align' => 'right',
                'color' => '#718096',
                'margin-top' => '30px',
                'padding-top' => '20px',
                'border-top' => '2px solid #e2e8f0',
                'font-style' => 'italic'
            ],
            'logo' => [
                'width' => '120px',
                'height' => 'auto',
                'margin-bottom' => '15px'
            ],
            'totalRow' => [
                'background-color' => '#f7fafc',
                'font-weight' => '700',
                'font-size' => '16px',
                'color' => '#1a365d'
            ]
        ];

        InvoiceLayout::create([
            'name' => 'Professional Blue',
            'template' => '<div>Professional invoice with gradient header and clean layout</div>',
            'style' => $professionalStyle,
            'is_default' => true,
        ]);

        // Modern Minimalist
        $modernStyle = [
            'container' => [
                'max-width' => '800px',
                'margin' => '0 auto',
                'padding' => '50px',
                'background-color' => '#fafafa'
            ],
            'header' => [
                'font-family' => "'Inter', 'Helvetica Neue', Arial, sans-serif",
                'font-size' => '32px',
                'font-weight' => '300',
                'color' => '#111827',
                'background-color' => 'transparent',
                'text-align' => 'left',
                'padding' => '0 0 20px 0',
                'border-bottom' => '3px solid #10b981',
                'margin-bottom' => '40px'
            ],
            'body' => [
                'font-family' => "'Inter', 'Helvetica Neue', Arial, sans-serif",
                'font-size' => '14px',
                'color' => '#374151',
                'line-height' => '1.8',
                'padding' => '0'
            ],
            'table' => [
                'border' => 'none',
                'width' => '100%',
                'border-collapse' => 'collapse',
                'margin-top' => '30px'
            ],
            'tableHeader' => [
                'background-color' => 'transparent',
                'color' => '#6b7280',
                'font-weight' => '500',
                'text-align' => 'left',
                'padding' => '12px 8px',
                'font-size' => '12px',
                'text-transform' => 'uppercase',
                'letter-spacing' => '1px',
                'border-bottom' => '2px solid #e5e7eb'
            ],
            'tableCell' => [
                'border-bottom' => '1px solid #f3f4f6',
                'padding' => '16px 8px',
                'font-size' => '14px',
                'color' => '#111827'
            ],
            'footer' => [
                'font-size' => '12px',
                'text-align' => 'center',
                'color' => '#9ca3af',
                'margin-top' => '50px',
                'padding-top' => '20px',
                'border-top' => '1px solid #e5e7eb'
            ],
            'logo' => [
                'width' => '100px',
                'height' => 'auto',
                'margin-bottom' => '10px'
            ],
            'totalRow' => [
                'background-color' => '#f9fafb',
                'font-weight' => '600',
                'font-size' => '15px',
                'color' => '#111827',
                'border-top' => '2px solid #10b981'
            ]
        ];

        InvoiceLayout::create([
            'name' => 'Modern Minimalist',
            'template' => '<div>Clean minimalist design with green accents</div>',
            'style' => $modernStyle,
            'is_default' => false,
        ]);

        // Corporate Classic
        $classicStyle = [
            'container' => [
                'max-width' => '800px',
                'margin' => '0 auto',
                'padding' => '40px',
                'background-color' => '#ffffff',
                'border' => '2px solid #2c3e50'
            ],
            'header' => [
                'font-family' => "'Georgia', 'Times New Roman', serif",
                'font-size' => '26px',
                'font-weight' => '700',
                'color' => '#2c3e50',
                'background-color' => '#ecf0f1',
                'text-align' => 'center',
                'padding' => '25px',
                'border-bottom' => '4px double #2c3e50',
                'margin-bottom' => '35px'
            ],
            'body' => [
                'font-family' => "'Georgia', 'Times New Roman', serif",
                'font-size' => '15px',
                'color' => '#2c3e50',
                'line-height' => '1.7',
                'padding' => '0 15px'
            ],
            'table' => [
                'border' => '2px solid #2c3e50',
                'width' => '100%',
                'border-collapse' => 'collapse',
                'margin-top' => '25px'
            ],
            'tableHeader' => [
                'background-color' => '#34495e',
                'color' => '#ffffff',
                'font-weight' => '700',
                'text-align' => 'left',
                'padding' => '12px 15px',
                'font-size' => '14px',
                'border' => '1px solid #2c3e50'
            ],
            'tableCell' => [
                'border' => '1px solid #95a5a6',
                'padding' => '12px 15px',
                'font-size' => '14px',
                'color' => '#2c3e50'
            ],
            'footer' => [
                'font-size' => '13px',
                'text-align' => 'center',
                'color' => '#7f8c8d',
                'margin-top' => '35px',
                'padding-top' => '25px',
                'border-top' => '2px solid #bdc3c7',
                'font-style' => 'italic'
            ],
            'logo' => [
                'width' => '110px',
                'height' => 'auto',
                'margin-bottom' => '12px'
            ],
            'totalRow' => [
                'background-color' => '#ecf0f1',
                'font-weight' => '700',
                'font-size' => '16px',
                'color' => '#2c3e50',
                'border-top' => '2px solid #2c3e50'
            ]
        ];

        InvoiceLayout::create([
            'name' => 'Corporate Classic',
            'template' => '<div>Traditional corporate style with serif fonts</div>',
            'style' => $classicStyle,
            'is_default' => false,
        ]);

        // Vibrant Creative
        $vibrantStyle = [
            'container' => [
                'max-width' => '800px',
                'margin' => '0 auto',
                'padding' => '40px',
                'background' => 'linear-gradient(to bottom, #fff5f7 0%, #ffffff 100%)'
            ],
            'header' => [
                'font-family' => "'Poppins', 'Arial', sans-serif",
                'font-size' => '30px',
                'font-weight' => '800',
                'color' => '#ffffff',
                'background' => 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                'text-align' => 'center',
                'padding' => '35px 20px',
                'border-radius' => '15px',
                'margin-bottom' => '35px',
                'box-shadow' => '0 8px 16px rgba(245, 87, 108, 0.3)'
            ],
            'body' => [
                'font-family' => "'Poppins', 'Arial', sans-serif",
                'font-size' => '15px',
                'color' => '#2d3436',
                'line-height' => '1.7',
                'padding' => '0 10px'
            ],
            'table' => [
                'border' => 'none',
                'width' => '100%',
                'border-collapse' => 'collapse',
                'margin-top' => '25px',
                'border-radius' => '10px',
                'overflow' => 'hidden'
            ],
            'tableHeader' => [
                'background' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'color' => '#ffffff',
                'font-weight' => '600',
                'text-align' => 'left',
                'padding' => '15px 12px',
                'font-size' => '13px',
                'text-transform' => 'uppercase',
                'letter-spacing' => '0.8px'
            ],
            'tableCell' => [
                'border-bottom' => '1px solid #fed7e2',
                'padding' => '14px 12px',
                'font-size' => '14px',
                'color' => '#2d3436'
            ],
            'footer' => [
                'font-size' => '13px',
                'text-align' => 'center',
                'color' => '#636e72',
                'margin-top' => '35px',
                'padding-top' => '25px',
                'border-top' => '2px dashed #fed7e2'
            ],
            'logo' => [
                'width' => '130px',
                'height' => 'auto',
                'margin-bottom' => '15px'
            ],
            'totalRow' => [
                'background' => 'linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%)',
                'font-weight' => '700',
                'font-size' => '16px',
                'color' => '#2d3436'
            ]
        ];

        InvoiceLayout::create([
            'name' => 'Vibrant Creative',
            'template' => '<div>Colorful modern design with gradients and rounded corners</div>',
            'style' => $vibrantStyle,
            'is_default' => false,
        ]);
    }
}