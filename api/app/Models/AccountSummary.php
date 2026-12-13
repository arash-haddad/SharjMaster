<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;
use TCG\Voyager\Traits\Resizable;
use TCG\Voyager\Traits\Translatable;

class AccountSummary extends Model
{
    use HasFactory;
    use DB;

    use Translatable;
    use Resizable;

    protected $translatable = [
        'unit_name',
        'block_name',
        'floor_name',
        'debt_category_name',
        'locale_debt',
        'locale_paid',
        'locale_remain',
    ];

    public const PUBLISHED = 'PUBLISHED';

    protected $guarded = [];

    protected $attributes = [
    ];

    protected $fillable = [
        'user_id',
        'building_id',
        'dispatch_id',
        'unit_id',
        'block_id',
        'floor_id',
        'debt_category_id',
        'cycle_id',
        'index',
        'debt',
        'paid',
        'remain',
        'debt_day',
        'full_name',
        'unit_name',
        'block_name',
        'floor_name',
        'debt_category_name',
        'cycle_name',
        'debt_start',
        'debt_end',
        'create_date',
    ];

    public $casts = [
        'debt' => 'float',
        'paid' => 'float',
        'remain' => 'float',
    ];

    public function getLocaleCreateDateAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->create_date)) : $this->create_date;
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public static function getDebt($buildingId, $localUserId, $uudId = null)
    {
        $debt = self::selectRaw('SUM(remain) AS remain_sum')
            ->where('building_id', $buildingId)
            ->where('user_id', $localUserId)
            ->when($uudId, function ($q, $uudId) {
                $q->whereIn('index', (array)$uudId);
            })
            ->value('remain_sum');
        return (float) $debt;
    }

    public static function debtCount($buildingId, $localUserId)
    {
        $cnt = self::selectRaw('COUNT(DISTINCT unit_id, block_id, floor_id, debt_category_id) AS remain_count')
            ->where('building_id', $buildingId)
            ->where('user_id', $localUserId)
            ->where("remain", '>', 0)
            ->value('remain_count');
        return (int) $cnt;
    }

    public static function getList($buildingId, $localUserId)
    {
        return self::selectRaw('id, unit_id, block_id, floor_id, debt_category_id,
                unit_name, block_name, floor_name, debt_category_name, cycle_name,
                GROUP_CONCAT(IF(remain, CONCAT(id, "-", remain), NULL) ORDER BY debt_start) AS detail,
                SUM(debt) AS debt, SUM(paid) AS paid, SUM(remain) AS remain')
            ->where('building_id', $buildingId)
            ->where('user_id', $localUserId)
            ->groupBy('unit_id')
            ->groupBy('block_id')
            ->groupBy('floor_id')
            ->groupBy('debt_category_id')
            ->having('remain', '>', 0)
            ->get()
            ->map(function ($row) {
                $row->locale_debt = _C($row->debt);
                $row->locale_paid = _C($row->paid);
                $row->locale_remain = _C($row->remain);
                // $row->detail = array_map(function ($item) { return explode('-', $item); }, explode(',', $row->detail));
                return $row;
            });
    }

    public static function getDetailedList($buildingId, $localUserId)
    {
        $list = [];
        self::select(
                'id', 'index', 'unit_id', 'block_id', 'floor_id', 'debt_category_id', 'debt_category_code',
                'unit_name', 'block_name', 'floor_name', 'debt_category_name',
                'cycle_name', 'debt_day', 'debt', 'paid', 'remain', 'create_date'
            )
            ->where('building_id', $buildingId)
            ->where('user_id', $localUserId)
            ->where('remain', '>', 0)
            ->whereNull('online_income_id') # hide account sumeries that paid with user (pending)
            ->orderBy('debt_start', 'desc')
            ->get()
            ->map(function ($row) use (&$list){
                $key = $row->unit_id . '-' . $row->block_id . '-' . $row->floor_id . '-' .
                    $row->debt_category_id . ($row->debt_category_code == 'etc' ? '/' . $row->index : '');

                if (empty($list[$key])) {
                    $list[$key] = [
                        'key' => $key,
                        'unit_id' => $row->unit_id,
                        'block_id' => $row->block_id,
                        'floor_id' => $row->floor_id,
                        'debt_category_id' => $row->debt_category_id,
                        'unit_name' => $row->unit_name,
                        'block_name' => $row->block_name,
                        'floor_name' => $row->floor_name,
                        'debt_category_name' => $row->debt_category_name,
                        'cycle_name' => $row->cycle_name,
                        'remain' => 0,
                        'locale_remain' => 0,
                        'paid' => 0,
                        'locale_paid' => 0,
                        'debt' => 0,
                        'locale_debt' => 0,
                        'detail' => [],
                    ];
                }

                $list[$key]['remain'] += (float)$row->remain;
                $list[$key]['locale_remain'] = _C($list[$key]['remain']);
                $list[$key]['paid'] += (float)$row->paid;
                $list[$key]['locale_paid'] = _C($list[$key]['paid']);
                $list[$key]['debt'] += (float)$row->debt;
                $list[$key]['locale_debt'] = _C($list[$key]['debt']);

                $list[$key]['detail'][] = [
                    "account_summary_id" => $row->id,
                    "user_unit_debt_id" => $row->index,
                    "debt_category_code" => $row->debt_category_code,
                    "cycle_name" => $row->cycle_name,
                    "debt_day" => $row->debt_day,
                    "locale_debt_day" => $row->debt_day > 1 ? "({$row->debt_day} روز)" : "",
                    "remain" => _R($row->remain),
                    "locale_remain" => _C($row->remain),
                    "paid" => _R($row->paid),
                    "locale_paid" => _C($row->paid),
                    "debt" => _R($row->debt),
                    "locale_debt" => _C($row->debt),
                    "create_date" => $row->create_date,
                    "locale_create_date" => _D($row->create_date, null, 'Y/m/d'),
                ];

            });

        foreach ($list as &$row) {
            $row['remain'] = _R($row['remain']);
            $row['paid'] = _R($row['paid']);
            $row['debt'] = _R($row['debt']);
        }

        return array_values($list);
    }
}
