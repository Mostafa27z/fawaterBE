<?php

namespace Modules\Corporate\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Client extends Model
{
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
}
