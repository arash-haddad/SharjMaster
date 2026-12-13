<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesktopVersion extends Model
{
    use HasFactory;
    use DB;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'minimum_version',
        'last_version',
    ];
}
