<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;
use TCG\Voyager\Traits\Resizable;
use TCG\Voyager\Traits\Translatable;

class AccountDetail extends Model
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
        'cycle_name',
        'locale_debtor',
        'locale_creditor',
        'locale_balance',
        'locale_create_date',
    ];

    public const PUBLISHED = 'PUBLISHED';

    protected $guarded = [];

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
        'debtor',
        'creditor',
        'balance',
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

    protected $attributes = [
    ];

    protected $casts = [
        "debtor" => "float",
        "creditor" => "float",
        "balance" => "float",
    ];

    public function getLocaleDebtStartAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->debt_start)) : $this->debt_start;
    }

    public function getLocaleDebtEndAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->debt_end)) : $this->debt_end;
    }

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
}
