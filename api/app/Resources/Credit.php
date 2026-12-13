<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class Credit extends Resource
{

    public static function setUserCredit(int $userId, int $incomeId, float $credit, bool $replace = false)
    {
        $useCredit = DB::table('xxuser_credit AS uc')
            ->where('uc.xincome_id', $incomeId)
            ->first();

        if ($useCredit->xreturn ?? false) {
            return false;
        }
        
        $payload = [
            'xuserid' => $userId,
            'xincome_id' => $incomeId,
            'xcredit' => $credit,
        ];    
        if (!!$useCredit) {
            $ucId = $useCredit->xuser_credit_id;
            if (!$replace) {
                $payload['xcredit'] += $useCredit->xcredit;
            }
            DB::table('xxuser_credit AS uc')
                ->where('uc.xincome_id', $incomeId)
                ->update($payload);
        } else {
            $ucId = DB::table('xxuser_credit')
                ->insertGetId($payload);
        }
        // debtInsert($incomeId, 'xxuser_credit', 2102, 21);
        return $ucId;
    }

    public static function getUserCredit(int $userId, ?int $buildingId = null)
    {
        $useCredit = DB::table('xxuser_credit AS uc')
            ->selectRaw('SUM(xcredit) AS credit_sum')
            ->join('xxincome AS i', 'i.xincome_id', 'uc.xincome_id')
            ->when($buildingId, function ($q, $buildingId) {
                $q->where('xbuilding_id', $buildingId);
            })
            ->where('uc.xuserid', $userId)
            ->where('uc.xcredit', '>', 0)
            ->where('uc.xreturn', 0)
            ->where('uc.xdiscount', 0)
            ->whereRaw('IFNULL(i.xconfirm, 1) = 1')
            ->value('credit_sum');

        return $useCredit ?? 0;
    }
}
