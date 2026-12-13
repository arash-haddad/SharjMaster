<?php

namespace App\Models;

use App\Traits\Crypt;
use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;

class Building extends Model
{
    use HasFactory;
    use DB;

    public $casts = [
        'creator' => 'array',
    ];

    protected $attributes = [
    ];

    public function getLocaleReportStartDateAttribute()
    {
        return App::isLocale('fa') ? CalendarUtils::strftime('Y/m/d', strtotime($this->report_start_date)) : $this->report_start_date;
    }

    public function users()
    {
        return $this->hasMany(User::class, 'building_id', 'id');
    }

    public function accounts()
    {
        return $this->hasMany(AccountDetail::class, 'building_id', 'id');
    }

    public function account_summaries()
    {
        return $this->hasMany(AccountSummary::class, 'building_id', 'id');
    }

    public function credits()
    {
        return $this->hasMany(Credit::class, 'building_id', 'id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'building_id', 'id');
    }

    public function isReady()
    {
        return !!$this->ready;
    }
}
