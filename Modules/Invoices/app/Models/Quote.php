<?php

namespace Modules\Invoices\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Currencies\Models\Currency;
use App\Models\User;

class Quote extends Model
{
    use HasFactory;

    protected $table = 'quotes';

    protected $fillable = [
        'user_id',
        'client_id',
        'client_name',
        'client_email',
        'client_address',
        'items',
        'currency_id',
        'quote_number',
        'subtotal',
        'tax',
        'total',
        'custom_fields',
        'style',
        'converted_invoice_id', // <-- new
        'converted_at',         // <-- new
    ];

    protected $casts = [
        'items' => 'array',
        'custom_fields' => 'array',
        'style' => 'array',
        'converted_at' => 'datetime',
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

    protected static function newFactory()
    {
        return \Modules\Invoices\Database\Factories\QuoteFactory::new();
    }
}
