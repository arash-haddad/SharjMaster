<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Traits\DB;

class User extends \TCG\Voyager\Models\User
{
    use HasFactory;
    use Notifiable;
    use DB;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'firebase_token' => 'array',
    ];

    protected $appends = [
        'credit',
        'user_unit_count',
    ];

    public function building()
    {
        return $this->belongsTo(Building::class, 'building_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'user_id');
    }

    public function getCreditAttribute()
    {
        return (float)Credit::getCredit($this->building_id, $this->local_user_id);
    }

    public function getUserUnitCountAttribute()
    {
        return AccountSummary::where('building_id', $this->building_id)
            ->where('user_id', $this->local_user_id)
            ->distinct('unit_id')
            ->count('unit_id') ?? 0;
    }
}
