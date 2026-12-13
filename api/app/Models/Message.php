<?php

namespace App\Models;

use App\Casts\LocaleTime;
use App\Traits\Crypt;
use App\Traits\DB;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends \TCG\Voyager\Models\User
{
    use HasFactory;
    use DB;
    use SoftDeletes;

    public $casts = [
        'edit_history' => 'array',
        'message_date' => LocaleTime::class,
    ];

    protected $translatable = [
    ];
    
    protected $attributes = [
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
