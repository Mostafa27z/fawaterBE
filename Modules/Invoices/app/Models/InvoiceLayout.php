<?php

namespace Modules\Invoices\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InvoiceLayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'template',
        'preview_image',
        'style',
        'is_default',
    ];

    protected $casts = [
        'style' => 'array',
        'is_default' => 'boolean',
    ];
    protected static function newFactory()
{
    return \Modules\Invoices\Database\Factories\InvoiceLayoutFactory::new();
}
}
