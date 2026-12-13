<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Config extends Model
{
    use HasFactory;
    use DB;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'value',
        'description',
    ];

    public static function get($key) {
        $config = self::where('key', $key)->value('value');
        return $config;
    }
}
