<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use TCG\Voyager\Models\User;

class Credit extends Model
{
    use HasFactory;
    use DB;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'building_id',
        'local_user_id',
        'credit',
    ];

    public static function getCredit($buildingId, $localUserId)
    {
        $credit = self::selectRaw('SUM(credit) AS credit_sum')
            ->where('building_id', $buildingId)
            ->where('local_user_id', $localUserId)
            ->value('credit_sum');
        return (float) $credit;
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }
}
