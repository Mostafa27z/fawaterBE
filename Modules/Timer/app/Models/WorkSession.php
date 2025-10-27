<?php

namespace Modules\Timer\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class WorkSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'corporate_id',
        'start_time',
        'end_time',
        'duration',
        'status'
    ];

    protected $casts = [
    'start_time' => 'datetime',
    'end_time' => 'datetime',
];

   
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

  
    public function corporate()
    {
        return $this->belongsTo(\App\Models\User::class, 'corporate_id');
    }
}
