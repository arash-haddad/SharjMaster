<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Morilog\Jalali\CalendarUtils;
use TCG\Voyager\Traits\Resizable;
use TCG\Voyager\Traits\Translatable;

class Notification extends Model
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
}
