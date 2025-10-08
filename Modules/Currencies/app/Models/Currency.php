<?php
namespace Modules\Currencies\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Currencies\Database\Factories\CurrencyFactory;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'symbol',
        'symbol_position',
        'exchange_rate',
        'is_default',
        'is_active',
        'decimal_places',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'exchange_rate' => 'decimal:8',
    ];

    /**
     * Override the factory to use the module factory.
     */
    protected static function newFactory()
    {
        return CurrencyFactory::new();
    }
}
