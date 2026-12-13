<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;

class Debt extends Resource
{
    public static function userPaidDetialQuery():string
    {
        // DEPRECATED do not use
        // debt sum
        return DB::table('xxuser_paid_detail AS upd')
            ->selectRaw('upd.xuser_unit_debt_id, SUM(xshare) AS xuser_paid')
            ->groupBy('upd.xuser_unit_debt_id')
            ->toSql();
    }

    public static function unitDebtList(int $buildingId, string $debtType, ?int $cycleDetailId = null, ?int $debtCategoryId = null, ?string $debtStart = null)
    {
        // debt sum
        // $updsSum = self::userPaidDetialQuery();

        $query = DB::table('xxunit_debt AS ud')
            ->selectRaw('dc.xdebt_category_id AS debt_category_id,
                ud.xunit_debt_id AS unit_debt_id,
                ud.xdebt_name AS debt_name,
                dc.xdebt_category_name AS debt_category_name,
                ud.xdebt_start AS debt_start,
                IFNULL(SUM(uud.xdebt_share), 0) AS debt_fee,
                IFNULL(SUM(uud.xuser_paid), 0) AS paid,
                SUM(IFNULL(uud.xdebt_share, 0) - IFNULL(uud.xuser_paid, 0)) AS remain')
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'ud.xdebt_category_id')
            ->leftJoin('xxuser_unit_debt AS uud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            // ->leftJoin(DB::Raw("($updsSum) AS upds"), 'uud.xuser_unit_debt_id', 'upds.xuser_unit_debt_id')
            ->where('dc.xbuilding_id', $buildingId)
            ->when($debtType == 'current', function ($qur) use ($cycleDetailId) {
                $qur->addSelect('cd.xcycle_detail_id AS cycle_detail_id', 'cd.xcycle_name AS cycle_name')
                    ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id')
                    ->where('dc.xdebt_type', 1)
                    ->where('dc.xdebtor_id', 1)
                    ->where('dc.xcycle_id', 1)
                    ->when($cycleDetailId, function ($qur, $cycleDetailId) {
                            $qur->where('cd.xcycle_detail_id', $cycleDetailId);
                        }
                    )
                    ->groupBy('ud.xcycle_detail_id')
                    ->orderBy('ud.xcycle_detail_id', 'DESC');
            })
            ->when($debtType == 'civil', function ($qur) use ($debtCategoryId, $debtStart) {
                $qur->where('dc.xdebt_type', 1)
                    ->where('dc.xdebtor_id', 2)
                    ->where('dc.xcycle_id', 2)
                    ->groupBy('ud.xdebt_start')
                    ->when($debtCategoryId, function ($q) use ($debtStart) {
                        $q->groupBy('ud.xunit_debt_id');
                        $q->when($debtStart, function ($q, $debtStart) {
                            $q->where('ud.xdebt_start', $debtStart);
                        });
                    })
                    ->orderBy('ud.xdebt_start', 'DESC')
                    ->orderBy('ud.xunit_id')
                    ->orderBy('ud.xunit_debt_id', 'DESC');
            })
            ->when($debtType == 'etc', function ($qur) {
                $qur->addSelect('ud.xdebt_name AS debt_category_name', 'xfull_name AS full_name', 'dc.xdebtor_id AS debtor_id', 'ud.xunit_id AS unit_id',
                        DB::Raw('CONCAT_WS(" / ", f.xfloor_name, u.xname) AS title'))
                    ->join('xxunit AS u', 'u.xunit_id', 'ud.xunit_id')
                    ->join('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
                    ->leftJoin('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
                    ->leftJoin('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
                    ->where('dc.xdebt_category_code', 'etc')
                    ->groupBy('ud.xunit_debt_id')
                    ->orderBy('ud.xunit_debt_id', 'DESC');
            })
            ->when($debtType == 'bill', function ($qur) use ($debtCategoryId, $debtStart) {
                $qur->addSelect('ud.xdebt_name AS debt_category_name', 'cd.xcycle_name AS cycle_name', 'ud.xdebt_start', 'u.xname AS title')
                    ->join('xxunit AS u', 'u.xunit_id', 'ud.xunit_id')
                    ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id') // not working
                    ->where('dc.xdebt_type', 5)
                    ->groupBy('ud.xdebt_start')
                    ->groupBy('dc.xdebt_category_id')
                    ->when($debtCategoryId, function ($qur, $debtCategoryId) use ($debtStart) {
                            $qur->where('dc.xdebt_category_id', $debtCategoryId)
                                ->where('ud.xdebt_start', $debtStart)
                                ->groupBy('ud.xunit_id');
                        }
                    );
            })
            ->orderBy('ud.xunit_id')
            ->orderBy('ud.xunit_debt_id', 'DESC');
        return $query;
    }

    public static function remain($userId)
    {
        // $updsSum = self::userPaidDetialQuery();

        return DB::table('xxuser_unit AS uu')
            ->selectRaw('SUM(IFNULL(xdebt_share, 0) - IFNULL(uud.xuser_paid, 0)) AS remain')
            ->join('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            // ->leftJoin(DB::raw("({$updsSum}) AS puud"), 'uud.xuser_unit_debt_id', 'puud.xuser_unit_debt_id')
            ->where('uu.xuser_id', $userId)
            ->groupBy('uu.xuser_id')
            ->value('remain');
    }

    public static function getUnitDebt(int $buildingId, int $cycleId, int $debtorId, int $debtTypeId, ?int $cycleDetailId, ?array $uintFilter = [])
    {
        $ud = DB::table('xxunit AS u')
            ->select('dc.xdebt_category_id', 'u.xunit_id', 'xdebt_formula',
                DB::raw('REPLACE(REPLACE(dcut.xdebt_formula, "[Area]", IFNULL(u.xarea, 0)), "[Residents]", IFNULL(u.xresident, 0)) AS unit_debt'),
                'ud.xunit_debt_id', 'dc.xdebt_category_name')
            ->join('xxdebt_category AS dc', 'u.xbuilding_id', 'dc.xbuilding_id')
            ->join('xxdebt_cat_unit_type AS dcut', 'dc.xdebt_category_id', 'dcut.xdebt_category_id')
            ->leftJoin('xxunit_debt AS ud', function ($qur) use ($cycleDetailId) {
                $qur->on('u.xunit_id', 'ud.xunit_id')
                    ->on('dc.xdebt_category_id', 'ud.xdebt_category_id')
                    ->where('ud.xcycle_detail_id', $cycleDetailId);
            })
            ->when($uintFilter, function ($qur, $uintFilter) {
                $qur->whereIn('u.xunit_id', $uintFilter);
            })
            ->where('u.xbuilding_id', $buildingId)
            ->where('dc.xcycle_id', $cycleId)
            ->where('dc.xdebtor_id', $debtorId)
            ->where('dc.xdebt_type', $debtTypeId)
            ->groupBy('u.xunit_id');

        return $ud;
    }

    public static function reformatUserUnitDebt(int $uudId)
    {
        DB::table('xxuser_unit AS uu')
            ->selectRaw('uud.xuser_unit_debt_id, xdebt_share, uu.xuser_id, SUM(xshare) AS share_sum')
            ->join('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->leftJoin('xxuser_paid_detail AS upd', 'uud.xuser_unit_debt_id', 'upd.xuser_unit_debt_id')
            ->where('uud.xuser_unit_debt_id', $uudId)
            ->groupBy('uud.xuser_unit_debt_id')
            ->groupBy('xdebt_share')
            ->groupBy('uu.xuser_id')
            ->get()
            ->each(function ($share) use ($uudId) {
                $upDetail = DB::table('xxuser_unit_debt AS uud')
                    ->select('uud.xuser_unit_debt_id', 'uud.xdebt_share', 'upd.xshare', 'upd.xuser_paid_detail_id',
                        'upd.xstatus', 'upd.xincome_id')
                    ->leftJoin('xxuser_paid_detail AS upd', 'uud.xuser_unit_debt_id', 'upd.xuser_unit_debt_id')
                    ->where('uud.xuser_unit_debt_id', $uudId);
                //
                if ($share->xdebt_share > $share->share_sum) {
                    $upDetail->update([
                        'xstatus' => 'H', // half paid
                    ]);

                } elseif ($share->xdebt_share < $share->share_sum) {
                    $tempShare = 0;
                    $flag = false;
                    $upDetail
                        ->orderBy('upd.xuser_paid_detail_id', 'ASC')
                        ->get()
                        ->each(function ($updRow) use (&$tempShare, &$flag, $share) {
                            if (!$flag) {
                                $tempShare += $updRow->xshare;
                                if ($share->xdebt_share < $tempShare) {
                                    $credit = $tempShare - $share->xdebt_share;
                                    if ($credit > 0) {
                                        $res = Credit::setUserCredit($share->xuser_id, $updRow->xincome_id, $credit);
                                        if (!$res) {
                                            return; // todo: checkthis
                                        }
                                    }
                                    $newShare = $updRow->xshare - $credit;
                                    DB::table('xxuser_paid_detail')
                                        ->where('xuser_paid_detail_id', $updRow->xuser_paid_detail_id)
                                        ->update([
                                            'xshare' => $newShare,
                                            'xstatus' => 'F',
                                        ]);
                                    $flag = true;
                                }
                            } else {
                                // debt_delete($updRow->xuser_paid_detail_id, "xxuser_paid_detail")
                                // asset_delete($updRow->xuser_paid_detail_id, "xxuser_paid_detail")
                                $res = Credit::setUserCredit($share->xuser_id, $updRow->xincome_id, $updRow->xshare);
                                if (!$res) {
                                    return; // todo: checkthis
                                }
                                DB::table('xxuser_paid_detail')
                                    ->where('xuser_paid_detail_id', $updRow->xuser_paid_detail_id)
                                    ->update([
                                        'xstatus' => 'D',
                                    ]);
                            }
                        });

                } elseif ($share->xdebt_share == $share->share_sum) {
                    $updLast = $upDetail->orderBy('upd.xuser_paid_detail_id', 'DESC')
                        ->first();
                    if ($updLast) {
                        DB::table('xxuser_paid_detail')
                            ->where('xuser_paid_detail_id', $updLast->xuser_paid_detail_id)
                            ->update([
                                'xstatus' => 'F',
                            ]);
                    }
                }
            });
        // delete D flags from user_paid_detail
        DB::delete('DELETE upd FROM xxuser_paid_detail AS upd
            JOIN xxuser_unit_debt AS uud ON (uud.xuser_unit_debt_id = upd.xuser_unit_debt_id)
            WHERE uud.xuser_unit_debt_id = ? AND upd.xstatus = "D"
        ', [$uudId]);
    }

    public static function clearUnfresUserUnitDebt(int $unitDebtId)
    {
        DB::table('xxuser_unit_debt')
            ->where('xfresh', false)
            ->where('xunit_debt_id', $unitDebtId)
            ->get()
            ->each(function ($row) {
                // asset_delete($row->xuser_unit_debt_id, 'xxuser_unit_debt');
                // debt_delete($row->xuser_unit_debt_id, 'xxuser_unit_debt');
                Debt::deleteUserUnitDebt($row->xuser_unit_debt_id, false);

            });

        DB::table('xxuser_unit_debt')
            ->where('xfresh', false)
            ->where('xunit_debt_id', $unitDebtId)
            ->delete();
        // true -> false
        DB::table('xxuser_unit_debt')
            ->where('xunit_debt_id', $unitDebtId)
            ->update([
                'xfresh' => false,
            ]);
    }

    public static function deleteUnitDebt(int $buildingId, array $udId)
    {

        $udList = [];
        $uudList = DB::table('xxuser_unit_debt AS uud')
            ->select('uud.xunit_debt_id', 'uud.xuser_unit_debt_id')
            ->join('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->where('u.xbuilding_id', $buildingId)
            ->whereIn('uud.xunit_debt_id', $udId)
            ->get()
            ->map(function ($row) use (&$udList) {
                $udList[] = $row->xunit_debt_id;
                return $row;
            })
            ->pluck('xuser_unit_debt_id')
            ->toArray();

        $updList = [];
        DB::table('xxuser_paid_detail AS upd')
            ->select('i.xuser_id', 'i.xincome_id', 'upd.xuser_paid_detail_id', 'upd.xshare')
            ->join('xxincome AS i', 'i.xincome_id', 'upd.xincome_id')
            ->whereIn('upd.xuser_unit_debt_id', $uudList)
            ->get()
            ->each(function ($row) use (&$updList) {
                $updList[] = $row->xuser_paid_detail_id;
                Credit::setUserCredit($row->xuser_id, $row->xincome_id, $row->xshare);
            });
        // xxasset_delete(xuser_paid_detail_id, 'xxuser_paid_detail')
        // xxdebt_delete(xuser_paid_detail_id, 'xxuser_paid_detail')

        if ($updList) {
            // delete xxuser_paid_detail
            DB::table('xxuser_paid_detail')
                ->whereIn('xuser_paid_detail_id', $updList)
                ->delete();
        }
        // xxasset_delete(xuser_unit_debt_id, 'xxuser_unit_debt')
        // xxdebt_delete(xuser_unit_debt_id, 'xxuser_unit_debt')

        if ($uudList) {
            // delete xxuser_unit_debt
            DB::table('xxuser_unit_debt')
                ->whereIn('xuser_unit_debt_id', $uudList)
                ->delete();
        }

        // xxasset_delete(xunit_debt_id, 'xxunit_debt')
        // xxconflict_delete_unit_debt(xunit_debt_id)

        if (empty($udList)) {
            throw new \Exception('نقص در اطلاعات ورودی');
        }
        // delete xxunit_debt
        DB::table('xxunit_debt')
            ->whereIn('xunit_debt_id', $udList)
            ->delete();
    }

    public static function deleteUserUnitDebt(int $uudId, bool $insert = true)
    {
        DB::table('xxincome AS i')
            ->select('i.xuser_id', 'i.xincome_id', 'upd.xshare')
            ->join('xxuser_paid_detail AS upd', 'i.xincome_id', 'upd.xincome_id')
            ->where('upd.xuser_unit_debt_id', $uudId)
            ->orderBy('i.xincome_id')
            ->each(function ($row) {
                $res = Credit::setUserCredit($row->xuser_id, $row->xincome_id, $row->xshare);
                if (!$res) {
                    throw new \Exception("عدم امکان ویرایش به دلیل عودت وجه");
                }
            });

        DB::table('xxdelete_list')
            ->insert([
                'xuser_unit_debt_id' => $uudId,
            ]);
    }

    public static function setUnitDebtStatus(int $unitDebtId)
    {
        DB::table('xxunit_debt AS ud')
            ->selectRaw('ud.xunit_debt_id, ud.xdebt, SUM(uud.xdebt_share) AS debt_share_sum')
            ->leftJoin('xxuser_unit_debt AS uud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->where('ud.xunit_debt_id', $unitDebtId)
            ->groupBy('ud.xunit_debt_id')
            ->groupBy('ud.xdebt')
            ->get()
            ->each(function ($row) {
                DB::table('xxunit_debt')
                    ->where('xunit_debt_id', $row->xunit_debt_id)
                    ->update([
                        'xstatus' => abs($row->xdebt - $row->debt_share_sum) < 1 ? 1 : 0,
                    ]);
            });
    }

    public static function firstDocument(int $userId, int $unitId)
    {
        return DB::table('xxfirst_document AS fd')
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'fd.xdebt_category_id')
            ->where('dc.xdebt_category_code', 'first_document')
            ->where('fd.xuser_id', $userId)
            ->where('fd.xunit_id', $unitId)
            ->value('xdebt');
    }

}
