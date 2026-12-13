<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class Building extends Resource
{

    public static function progress(int $buildingId)
    {
        $res = DB::table('xxunit AS u')
            ->selectRaw('COUNT(DISTINCT IF(
                uu.xuser_unit_type_id = 1 AND
                uu.xuser_unit_status_id = 1, u.xunit_id, NULL)) AS complete,
                COUNT(DISTINCT u.xunit_id) AS total,
                COUNT(DISTINCT IF(fd.xdebt > 0, fd.xfirst_document_id, NULL)) AS debt_count')
            ->leftJoin('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
            ->leftJoin('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->leftJoin('xxfirst_document AS fd', function ($q) {
                $q->on('us.xuser_id', 'fd.xuser_id');
                $q->on('u.xunit_id', 'fd.xunit_id');
            })
            ->where('u.xbuilding_id', $buildingId)
            ->first();

        if (!$res || !$res->total) {
            return [
                'total' => 0,
                'complete' => 0,
                'remain' => 0,
                'percent' => 0,
                'debt_count' => 0,
            ];
        }

        return [
            'total' => $res->total,
            'complete' => $res->complete ?? 0,
            'remain' => $res->total - $res->complete,
            'percent' => round($res->complete / $res->total * 100),
            'debt_count' => $res->debt_count ?? 0,
        ];
    }
}
