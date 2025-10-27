<?php

namespace Modules\Invoices\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Currencies\Models\Currency;
use App\Models\User;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
    'user_id',
    'client_id',
    'client_name',
    'client_email',
    'client_address',
    'items',
    'currency_id',
    'layout_id',
    'subtotal',
    'tax',
    'total',
    'invoice_number',
    'custom_fields',
    'style',
];


    protected $casts = [
        'items' => 'array',
        'custom_fields' => 'array',
        'style' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
    public function client()
{
    return $this->belongsTo(\Modules\Corporate\Models\Client::class);
}

public function layout()
{
    return $this->belongsTo(\Modules\Invoices\Models\InvoiceLayout::class);
}
protected static function newFactory()
{
    return \Modules\Invoices\Database\Factories\InvoiceFactory::new();
}

}
