<?php

namespace Modules\Corporate\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Client extends Model
{
    use HasFactory;
    protected $fillable = [
        'name', 'email', 'phone', 'address',
        'corporate_id', 'added_by', 'balance', 'active'
    ];

    public function corporate()
    {
        return $this->belongsTo(User::class, 'corporate_id');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
    protected static function newFactory()
    {
        return \Modules\Corporate\Database\Factories\ClientFactory::new();
    }
}
