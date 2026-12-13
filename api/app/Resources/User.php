<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class User extends Resource
{

    public static function credit($userId, $buildingId = null)
    {
        return Credit::getUserCredit($userId, $buildingId);
    }

    public static function status($userId)
    {
        $info = DB::table('users AS us')
            ->select('b.id AS building_id', 'u.xunit_id AS unit_id', 'b.ready', 'r.name AS role')
            ->leftJoin('roles AS r', 'r.id', 'us.role_id')
            ->leftJoin('buildings AS b', 'b.id', 'us.building_id')
            ->leftJoin('xxunit AS u', 'b.id', 'u.xbuilding_id')
            ->where('us.id', $userId)
            ->first();

        if (empty($info->building_id)) {
            return ['role' => $info->role, 'state' => 'create-building'];
        }

        if (empty($info->unit_id)) {
            return ['role' => $info->role, 'state' => 'create-unit'];
        }

        if (empty($info->ready)) {
            return ['role' => $info->role, 'state' => 'register-dashboard'];
        }

        return ['role' => $info->role, 'state' => 'home'];
    }
}
