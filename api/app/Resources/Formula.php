<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class Formula extends Resource
{

    public static function parse(string $type, int $buildingId)
    {
        $formula = DB::table('xxdebt_cat_unit_type AS dcut')
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'dcut.xdebt_category_id')
            ->where('xbuilding_id', $buildingId)
            ->when($type == 'current', function ($qur) {
                $qur->where('xdebt_type', 1)
                    ->where('xdebtor_id', 1)
                    ->where('xcycle_id', 1);
            }, function ($qur) {
                $qur->where('xdebt_type', 1)
                    ->where('xdebtor_id', 2)
                    ->where('xcycle_id', 2);
            })
            ->value('xdebt_formula');

        $fix = 0;
        $area = 0;
        $residents = 0;

        if (preg_match_all('/((\[Area\]|\[Residents\])\*)?(\d+)/', $formula, $match)) {
            foreach ($match[2] as $key => $sign) {
                if ($sign == "") {
                    $fix = $match[3][$key];
                } elseif ($sign == "[Area]") {
                    $area = $match[3][$key];
                } elseif ($sign == "[Residents]") {
                    $residents = $match[3][$key];
                }
            }
        }

        $title = [];
        if ($fix) {
            $title[] = "مبلغ ثابت {$fix}";
        }
        if ($area) {
            $title[] = "متراژ واحد × {$area}";
        }
        if ($residents) {
            $title[] = "تعداد ساکنین × {$residents}";
        }
        $title = implode(' + ', $title);;

        return [
            'empty' => $fix == 0 && $area == 0 && $residents == 0,
            'fix' => $fix,
            'area' => $area,
            'residents' => $residents,
            'title' => $title,
        ];
    }

    public static function status(int $buildingId)
    {
        $data = DB::table('xxunit AS u')
            ->selectRaw('
                COUNT(IF(u.xarea IS NULL, u.xunit_id, NULL)) AS empty_area_count,
                COUNT(IF(u.xresident = 0, u.xunit_id, NULL)) AS empty_resident_count,
                SUM(u.xarea) AS area_sum,
                SUM(u.xresident) AS resident_count
            ')
            ->where('u.xbuilding_id', $buildingId)
            ->first();

        // empty_area_count
        // empty_resident_count
        // area_sum
        // resident_count
        return (array)$data;
    }
}
