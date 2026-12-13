<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;
use TCG\Voyager\Traits\Resizable;
use TCG\Voyager\Traits\Translatable;

class Expense extends Model
{
    use HasFactory;
    use DB;

    use Translatable;
    use Resizable;

    protected $translatable = [
        'expense_category_name',
        'expense_fee_sum',
        'fund_fee_sum',
        'related_to',
    ];

    public const PUBLISHED = 'PUBLISHED';

    protected $guarded = [];

    protected $attributes = [
    ];

    protected $fillable = [
        'building_id',
        'local_expense_id',
        'fund_id',
        'expense_category_id',
        'debt_category_id',
        'expense_fee',
        'fund_fee',
        'expense_date',
        'fund_date',
        'fund_name',
        'expense_category_name',
        'debt_category_name',
        'created_at',
        'updated_at',
    ];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function getLocaleExpenseDateAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->expense_date)) : $this->expense_date;
    }

    public static function getResource()
    {
        return self::selectRaw('expense_category_id, expense_category_name, 
                SUM(expense_fee) AS expense_fee_sum,
                SUM(fund_fee) AS fund_fee_sum,
                IFNULL(MAX(debt_category_name), "' . __('shm.field.other_incomes') . '") AS related_to')
            ->join('buildings', function($join) {
                $join->on('buildings.id', 'expenses.building_id')
                    ->where('expense_date', '>=', \DB::Raw('IFNULL(report_start_date, "1970-01-01")'));
            });
    }

    public static function getList($buildingId, $group = 'expense_category_id', $filter = null) {
        return self::getResource()
            ->where('building_id', $buildingId)
            ->when($filter, function ($q) use ($group, $filter){
                $q->where($group, $filter);
            })
            ->groupBy($group)
            ->get()
            ->map(function ($row) {
                $row->locale_expense_fee_sum = _C($row->expense_fee_sum);
                $row->locale_fund_fee_sum = _C($row->fund_fee_sum);
                $row->locale_remain_sum = _C(max(0, $row->expense_fee_sum - $row->fund_fee_sum));

                return $row;
            });
    }
}
