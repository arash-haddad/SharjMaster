<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;
use TCG\Voyager\Traits\Resizable;
use TCG\Voyager\Traits\Translatable;

class Chart extends Model
{
    use HasFactory;
    use DB;

    use Translatable;
    use Resizable;

    protected $translatable = [];

    public const PUBLISHED = 'PUBLISHED';

    protected $guarded = [];

    protected $attributes = [
        'locale_expense_date',
    ];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function getLocaleExpenseDateAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->expense_date)) : $this->expense_date;
    }

    public static function getExpensePieByCategory($buildingId)
    {
        $list = Expense::getList($buildingId);
        $res = [];
        foreach ($list as $key => $row) {
            $res[] = [
                'value' => (float) $row->expense_fee_sum,
                'name' => $row->expense_category_name,
            ];
        }
        return $res;
    }

    public static function getExpensePieByIncome($buildingId)
    {
        $list = Expense::getList($buildingId, 'debt_category_id');
        $res = [];
        foreach ($list as $key => $row) {
            $res[] = [
                'value' => (float) $row->expense_fee_sum,
                'name' => $row->related_to,
            ];
        }
        return $res;
    }
}
