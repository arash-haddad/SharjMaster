<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class Cycle extends Resource
{

    public static function createTempDate(string $startDate, ?string $endDate = null, string $table = 'tmp_date')
    {
        DB::statement("CREATE TEMPORARY TABLE IF NOT EXISTS `$table` (
            xdate DATE NOT NULL,
            PRIMARY KEY (xdate)
        )");

        $curDate = $startDate;
        $dateCount = (new \DateTime($startDate))->diff(new \DateTime($endDate ?? $startDate))->format('%a') + 1;

        for ($day = 1; $day <= $dateCount; $day++) {
            DB::insert('INSERT IGNORE INTO tmp_date VALUES(?)', [$curDate]);
            $curDate = date('Y-m-d', strtotime($curDate . ' + 1 day'));
        }

        return $table;
    }
}
