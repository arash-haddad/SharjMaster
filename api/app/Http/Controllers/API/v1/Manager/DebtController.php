<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Helpers\Math;
use App\Http\Controllers\Controller;
use App\Resources\Credit;
use App\Resources\Cycle;
use App\Resources\Debt;
use App\Resources\Formula;
use App\Resources\Unit;
use App\Traits\MessageTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;
use PhpOffice\PhpSpreadsheet\Calculation\TextData\Replace;

class DebtController extends Controller
{
    use Math;

    ### index_formula
    public function index_formula(Request $request)
    {
        $user = authUser();
        $type = $request->type;
        $cdId = $request->cycle_detail_id;
        $dcId = $request->debt_category_id;
        $debtStart = $request->debt_start;

        if ($type == 'bill') {
            return $this->index_bill($request);
        }
        $type = $type == 'civil' ? 'civil' : 'current';

        $debtSum = 0;
        $remainSum = 0;

        $data = Debt::unitDebtList(buildingId: $user->building_id, debtType: $type, cycleDetailId: $cdId, debtCategoryId: $dcId, debtStart: $debtStart)
            ->when($dcId, function ($q, $dcId) {
                $q->addSelect('ud.xdebt_name AS debt_category_name', 'u.xname AS title'/* , 'ud.xdebt AS debt_fee' */)
                    //->selectRaw('IFNULL(xdebt, 0) - IFNULL(SUM(xuser_paid), 0) AS remain')
                    ->join('xxunit AS u', 'u.xunit_id', 'ud.xunit_id')
                    ->where('dc.xdebt_category_id', $dcId)
                    ->groupBy('ud.xunit_id');
            })
            ->orderBy('ud.xunit_id')
            ->get()
            ->map(function ($row) use ($dcId, &$debtSum, &$remainSum) {
                $debtSum += $row->debt_fee;
                $remainSum += $row->remain;
                $row->locale_debt_fee = _C($row->debt_fee);
                $row->paid = _C($row->paid);
                $row->remain = _C($row->remain);
                $row->cycle_name = $row->cycle_name ?? CalendarUtils::strftime("F-Y", strtotime($row->debt_start));
                return $row;
            });
// debt_fee, remain
        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'icon' => 'TargetMoney',
                'color' => '#00CFE8',
                'debt_sum' => _C($debtSum),
                'remain_sum' => _C($remainSum),
                'list' => $data,
            ],
        ]);
    }

    ### index_etc
    public function index_etc(Request $request)
    {
        $user = authUser();

        $data = Debt::unitDebtList(buildingId: $user->building_id, debtType: 'etc', cycleDetailId: null)
            ->get()
            ->map(function ($row) {
                $res = [
                    'unit_debt_id' => $row->unit_debt_id,
                    'unit_id' => $row->unit_id,
                    'debt_category_id' => $row->debt_category_id,
                    'title' => $row->title,
                    'full_name' => $row->full_name ?? '---',
                    'debt_name' => $row->debt_name,
                    'debt_fee' => $row->debt_fee,
                    'locale_debt_fee' => _C($row->debt_fee),
                    'debtor_id' => $row->debtor_id,
                    'paid' => _C($row->paid),
                    'remain' => _C($row->remain),
                    'cycle_name' => $row->cycle_name ?? CalendarUtils::strftime("F-Y", strtotime($row->debt_start)),
                ];

                return $res;
            });

        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'icon' => 'TargetMoney',
                'color' => '#00CFE8',
                'list' => $data,
            ],
        ]);

    }
    ### index_bill
    public function index_bill(Request $request)
    {
        $user = authUser();
        $search = $request->search;
        $dcId = $request->debt_category_id;
        $debtStart = $request->debt_start;

        $debtSum = $remainSum = 0;
        $data = Debt::unitDebtList(buildingId: $user->building_id, debtType: 'bill', debtCategoryId: $dcId, debtStart: $debtStart)
            ->get()
            ->map(function ($row) use ($dcId, &$debtSum, &$remainSum) {
                $debtSum += $row->debt_fee;
                $remainSum += $row->remain;
                $res = [
                    'debt_category_id' => $row->debt_category_id,
                    'unit_debt_id' => $row->unit_debt_id,
                    'debt_name' => $row->debt_name,
                    'debt_category_name' => $row->debt_name,
                    'debt_start' => $row->debt_start,
                    'debt_fee' => $row->debt_fee,
                    'locale_debt_fee' => _C($row->debt_fee),
                    'paid' => _C($row->paid),
                    'remain' => _C($row->remain),
                    'cycle_detail_id' => null,
                    'cycle_name' => $row->cycle_name ?? CalendarUtils::strftime("F-Y", strtotime($row->debt_start)),
                    'title' => '',
                ];
                if ($dcId) {
                    $res['title'] = $row->title;
                }

                return $res;
            });

        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'icon' => 'TargetMoney',
                'color' => '#00CFE8',
                'debt_sum' => _C($debtSum),
                'remain_sum' => _C($remainSum),
                'list' => $data,
            ],
        ]);

    }

    ### detail
    public function detail(Request $request)
    {
        $user = authUser();
        // load data with debt_category_id
        $udId = $request->unit_debt_id;

        // $updsSum = Debt::userPaidDetialQuery();

        $remainSum = $debtFee = 0;
        $list = DB::table('xxunit_debt AS ud')
            ->select(
                'uud.xuser_unit_debt_id AS user_unit_debt_id',
                'xfull_name AS name',
                'uud.xdebt_day AS debt_day',
                'uud.xdebt_share AS debt_share',
                'uud.xuser_paid AS paid',
                'ud.xdebt AS debt_fee',
            )
            ->join('xxuser_unit_debt AS uud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'ud.xdebt_category_id')
            ->join('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id')
            // ->leftJoin(DB::Raw("($updsSum) AS upds"), 'uud.xuser_unit_debt_id', 'upds.xuser_unit_debt_id')
            ->where('ud.xunit_debt_id', $udId)
            ->where('dc.xbuilding_id', $user->building_id)
            ->orderBy('uud.xuser_unit_debt_id')
            ->get()
            ->map(function ($row) use(&$remainSum, &$debtFee) {
                $row->paid = (float)$row->paid;
                $remainSum += $row->debt_share - $row->paid;
                $debtFee = $row->debt_fee;
                unset($row->debt_fee);
                $row->remain = _C($row->debt_share - $row->paid);
                $row->debt_share = _C($row->debt_share);
                $row->paid = _C($row->paid);
                return $row;
            });

        return response()->json([
            'status' => 'success',
            'debt_fee' => $debtFee,
            'locale_debt_fee' => _C($debtFee),
            'remain_sum' => _C($remainSum),
            'list' => $list,
        ]);
    }

    ### refresh
    public function refresh(Request $request)
    {
        $user = authUser();
        $udId = $request->unit_debt_id;

        DB::beginTransaction();

        $unit = DB::table('xxunit AS u')
            ->select('ud.xunit_debt_id', 'dc.xcycle_id', 'ud.xcycle_detail_id', 'u.xunit_id')
            ->selectRaw('REPLACE(REPLACE(dcut.xdebt_formula, "[Area]", u.xarea), "[Residents]", u.xresident) AS unit_debt')
            ->join('xxdebt_category AS dc', 'u.xbuilding_id', 'dc.xbuilding_id')
            ->join('xxdebt_cat_unit_type AS dcut', 'dc.xdebt_category_id', 'dcut.xdebt_category_id')
            ->join('xxunit_debt AS ud', function ($q) {
                $q->on('u.xunit_id', 'ud.xunit_id');
                $q->on('dc.xdebt_category_id', 'ud.xdebt_category_id');
            })
            ->where('u.xbuilding_id', $user->building_id)
            ->where('ud.xunit_debt_id', $udId)
            ->first();
        // calculate
        $unit->unit_debt = $this->calculate($unit->unit_debt);
        DB::table('xxunit_debt')
            ->where('xunit_debt_id', $unit->xunit_debt_id)
            ->update([
                'xdebt' => $unit->unit_debt,
            ]);
        // frm_unit_debt line 373
        $type = $unit->xcycle_id == 1 ? 'current' : 'civil';

        if ($type == 'current') {
            $month = DB::table('xxcycle_detail')
                ->selectRaw('*, DATEDIFF(xcycle_end, xcycle_start) + 1 AS date_diff')
                ->where('xcycle_detail_id', $unit->xcycle_detail_id)
                ->first();

            if (!$month) {
                throw new \Exception("invalid cycle_detail_id");
            }
        } else {
            $month = new \stdClass;
            $month->xcycle_start = $month->xcycle_end = date('Y-m-d');
            $month->date_diff = 1;
            $month->xcycle_name = CalendarUtils::strftime("F-Y");
        }
        $dateTable = Cycle::createTempDate($month->xcycle_start, $month->xcycle_end);
        // find the unit resident
        $residentStat = Unit::residentStatus($unit->xunit_id, $dateTable, type: $type);
        // insert
        foreach ($residentStat['resident_list'] as $uuId => $dateList) {
            // empty days
            if ($uuId == -1) {
                // save emtpy resident day count in conflict table
                $emptyCnt = $residentStat['date_count'][-1] ?? 0;
                //todo: set_conflict_unknown_user_debt($udId, $unit->xunit_id, $month->xcycle_start, $month->xcycle_end)
                try {
                    Debt::clearUnfresUserUnitDebt($udId);
                    Debt::setUnitDebtStatus($udId);
                } catch (\Throwable $e) {
                    DB::rollBack();
                    continue;
                } // todo: add message
                DB::commit();
                continue;
            }
            // user_unit_debt_insert
            $uuDebt = DB::table('xxuser_unit_debt')
                ->where('xuser_unit_id', $uuId)
                ->where('xunit_debt_id', $udId);

            $payload = [
                'xuser_unit_id' => $uuId,
                'xunit_debt_id' => $udId,
                'xdebt_day' => count($dateList),
                'xdebt_share' => $unit->unit_debt * count($dateList) / $month->date_diff,
                'xfresh' => true,
            ];
            $uudId = $uuDebt->value('xuser_unit_debt_id');
            if (!$uudId) {
                DB::table('xxuser_unit_debt')->insert($payload);
            // } elseif ($payload['xdebt_share'] == 0) {
            //     $uuDebt->delete();
            } else {
                $uuDebt->update($payload);
                Debt::reformatUserUnitDebt($uudId);
            }

        }

        try {
            Debt::clearUnfresUserUnitDebt($udId);
            Debt::setUnitDebtStatus($udId);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $e->getMessage();
        } // todo: add message
        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'بدهی مشمولان این واحد به روز شد.',
        ]);
    }

    ### store_formula
    public function store_formula(Request $request)
    {
        $user = authUser();

        $type = $request->type == 'civil' ? 'civil' : 'current';
        $cdId = $request->cycle_detail_id;
        $debtor = $request->debtor ?? [];

        $formula = Formula::parse($type, $user->building_id);
        if ($formula['empty']) {
            return response()->json([
                'status' => 'error',
                'message' => 'لطفا فرمول محاسبه شارژ را با استفاده از دکمه «ثبت فرمول» مشخص کنید.',
            ], 400);
        }
        $status = Formula::status($user->building_id);
        if ($formula['area'] && $status['empty_area_count']) {
            return response()->json([
                'status' => 'error',
                'message' => "برای {$status['empty_area_count']} واحد متراژ ثبت نشده است. لطفا با استفاده از دکمه «ثبت متراژ» مقادیر لازم را تکمیل کنید.",
            ], 400);
        }

        // for current debt
        $cycleId = 1;
        $debtorId = 1;
        $debtTypeId = 1;

        if ($type == 'civil') {
            $cycleId = 2;
            $debtorId = 2;
            $debtTypeId = 1;
        }

        if ($type == 'current') {
            $month = DB::table('xxcycle_detail')
                ->selectRaw('*, DATEDIFF(xcycle_end, xcycle_start) + 1 AS date_diff')
                ->where('xcycle_detail_id', $cdId)
                ->first();

            if (!$month) {
                throw new \Exception("invalid cycle_detail_id");
            }
        } else {
            $month = new \stdClass;
            $month->xcycle_start = $month->xcycle_end = date('Y-m-d H:i:s');
            $month->date_diff = 1;
            $month->xcycle_name = CalendarUtils::strftime("F-Y");
        }

        $dateTable = Cycle::createTempDate($month->xcycle_start, $month->xcycle_end);

        $unitDebt = Debt::getUnitDebt(buildingId: $user->building_id, cycleId: $cycleId, debtorId: $debtorId, debtTypeId: $debtTypeId,
            cycleDetailId: $cdId, uintFilter: $debtor)
            ->get();

        $counter = ['insert' => 0, 'update' => 0];
        $debtSum = 0;
        $dcId = $unitDebt->first()->xdebt_category_id ?? 0;
        // loop on unitDebt
        $udIdList = [];
        $unitDebt->each(function ($unit) use ($cdId, $month, $dateTable, &$counter, &$debtSum, $type, &$udIdList) {
            // calculate
            $unit->unit_debt = $this->calculate($unit->unit_debt);
            $debtSum += $unit->unit_debt;
            $payload = [
                'xunit_id' => $unit->xunit_id,
                'xdebt_category_id' => $unit->xdebt_category_id,
                'xcycle_detail_id' => $cdId,
                'xdebt_name' => $unit->xdebt_category_name,
                'xdebt_comments' => $month->xcycle_name,
                'xdebt' => $unit->unit_debt,
                'xdebt_start' => $month->xcycle_start,
                'xdebt_end' => $month->xcycle_end,
            ];
            // create xxunit_debt record if not exists
            if (!$unit->xunit_debt_id || $type == 'civil') {
                $udId = DB::table('xxunit_debt')->insertGetId($payload);
                $counter['insert']++;
            } else {
                $udId = $unit->xunit_debt_id;
                DB::table('xxunit_debt')
                    ->where('xunit_debt_id', $udId)
                    ->update($payload);
                $counter['update']++;
            }
            $udIdList[] = $udId;
            // frm_unit_debt line 373
            //todo: asset_insert($udId, 1, $dcId, "xxunit_debt", 1102, 11);
            // find the unit resident
            $residentStat = Unit::residentStatus($unit->xunit_id, $dateTable, type: $type);
            // insert
            foreach ($residentStat['resident_list'] as $uuId => $dateList) {
                DB::beginTransaction();
                // empty days
                if ($uuId == -1) {
                    // save emtpy resident day count in conflict table
                    $emptyCnt = $residentStat['date_count'][-1] ?? 0;
                    //todo: set_conflict_unknown_user_debt($udId, $unit->xunit_id, $month->xcycle_start, $month->xcycle_end)
                    try {
                        Debt::clearUnfresUserUnitDebt($udId);
                        Debt::setUnitDebtStatus($udId);
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        continue;
                    } // todo: add message
                    DB::commit();
                    continue;
                }
                // user_unit_debt_insert
                $uuDebt = DB::table('xxuser_unit_debt')
                    ->where('xuser_unit_id', $uuId)
                    ->where('xunit_debt_id', $udId);

                $payload = [
                    'xuser_unit_id' => $uuId,
                    'xunit_debt_id' => $udId,
                    'xdebt_day' => count($dateList),
                    'xdebt_share' => $unit->unit_debt * count($dateList) / $month->date_diff,
                    'xfresh' => true,
                ];
                $uudId = $uuDebt->value('xuser_unit_debt_id');
                if (!$uudId) {
                    DB::table('xxuser_unit_debt')->insert($payload);
                // } elseif ($payload['xdebt_share'] == 0) {
                //     $uuDebt->delete();
                } else {
                    $uuDebt->update($payload);
                    Debt::reformatUserUnitDebt($uudId);
                }
                DB::commit();
            }
            // remove unfresh records & unset fresh flag
            DB::beginTransaction();
            try {
                Debt::clearUnfresUserUnitDebt($udId);
                Debt::setUnitDebtStatus($udId);
            } catch (\Throwable $e) {
                DB::rollBack();
                return;
            } // todo: add message
            DB::commit();
        });

        // return data based on unit
        $debtorList = DB::table('xxuser_unit_debt AS uud')
            ->select('us.xuser_id', 'us.xfull_name', 'f.xfloor_id', 'f.xfloor_name', 'u.xunit_id', 'u.xname', 'uud.xdebt_share')
            ->join('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->join('xxunit_debt AS ud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->when($debtor, function ($qur, $debtor) {
                $qur->whereIn('u.xunit_id', $debtor);
            })
            ->whereIn('ud.xunit_debt_id', $udIdList)
            ->where('ud.xdebt_category_id', $dcId)
            ->where('ud.xcycle_detail_id', $cdId)
            ->get()
            ->map(function ($row) {
                $res = [
                    'user' => [
                        'user_id' => $row->xuser_id,
                        'name' => $row->xfull_name,
                    ],
                    'floor' => [
                        'floor_id' => $row->xfloor_id,
                        'floor_name' => $row->xfloor_name,
                    ],
                    'unit' => [
                        'unit_id' => $row->xunit_id,
                        'unit_name' => $row->xname,
                    ],
                    'debt_share' => _C($row->xdebt_share),
                ];
                return $res;
            });

        DB::commit();

        MessageTrait::sendToAdmins("شارژ " . ($type == 'current' ? 'جاری' : 'عمرانی') . ": {$month->xcycle_name} - " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'message' => 'شارژ ' . ($type == 'current' ? 'جاری' : 'عمرانی') . ' با موفقیت ثبت شد',
            'debt_fee' => _C($debtSum),
            'cycle' => $month->xcycle_name,
            'debtor_title' => ($counter['insert'] + $counter['update']) . ' واحد',
            'insert_count' => $counter['insert'],
            'update_count' => $counter['update'],
            'formula' => $formula['title'],
            'download_link' => 'http://sharjmaster.com/xDer364jdo-sZk/mehr-1401-25463.pdf',
            'debtor_list' => $debtorList,
        ]);
    }
    ### store_etc
    public function store_etc(Request $request)
    {
        $user = authUser();
        // $user->building_id = 1704816362;

        $debtTitle = $request->debt_title;
        $unitDebt = abs($request->debt_fee);
        $uuId = $request->user_unit_id;
        $dId = $request->debtor_id;

        $month = new \stdClass;
        $month->xcycle_start = $month->xcycle_end = date('Y-m-d H:i:s');
        $month->date_diff = 1;
        $month->xcycle_name = CalendarUtils::strftime("F-Y");

        $unit = DB::table('xxunit AS u')
            ->select('u.xunit_id', 'dc.xdebt_category_id', 'us.xfull_name', 'u.xname')
            ->join('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxdebt_category AS dc', 'u.xbuilding_id', 'dc.xbuilding_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->where('dc.xdebt_type', 2)
            ->where('dc.xdebt_category_code', 'etc')
            ->where('dc.xdebtor_id', $dId)
            ->where('uu.xuser_unit_id', $uuId)
            ->first();
        // create xxunit_debt record
        $udId = DB::table('xxunit_debt')->insertGetId([
            'xunit_id' => $unit->xunit_id,
            'xdebt_category_id' => $unit->xdebt_category_id,
            'xcycle_detail_id' => 0,
            'xdebt_name' => $debtTitle,
            'xdebt_comments' => $month->xcycle_name,
            'xdebt' => $unitDebt,
            'xdebt_start' => $month->xcycle_start,
            'xdebt_end' => $month->xcycle_end,
        ]);

        //todo: asset_insert($udId, 1, $dcId, "xxunit_debt", 1102, 11);
        DB::table('xxuser_unit_debt')->insert([
            'xuser_unit_id' => $uuId,
            'xunit_debt_id' => $udId,
            'xdebt_day' => $month->date_diff,
            'xdebt_share' => $unitDebt,
            'xfresh' => false,
        ]);
        Debt::setUnitDebtStatus($udId);

        $unit->xname = str_replace('واحد', '', $unit->xname);

        MessageTrait::sendToAdmins("شارژ متفرقه: {$month->xcycle_name} - " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'message' => 'بدهی متفرقه با موفقیت ثبت شد',
            'debt_fee' => _C($unitDebt),
            'debt_title' => $debtTitle,
            'full_name' => "{$unit->xfull_name} (واحد {$unit->xname})",
            'download_link' => 'http://sharjmaster.com/xDer364jdo-sZk/mehr-1401-25463.pdf',
        ]);
    }

    ### store_bill
    public function store_bill(Request $request)
    {
        $user = authUser();

        // $billTitle = $request->bill_title;
        $dcId = $request->debt_category_id;
        $billFee = $request->bill_fee;
        $splitTypeId = $request->split_type_id ?? $request->formula_type /*DEPRICATED*/;
        $debtor = $request->debtor ?: [];
        $description = $request->description ?: null;

        if ($splitTypeId == 3 /* split by footage */ && !Unit::allOk($user->building_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'متراژ واحدها تکمیل نشده. کلیه واحدها باید دارای متراژ غیر صفر باشند.',
            ]);
        }

        $month = new \stdClass;
        $month->xcycle_start = $month->xcycle_end = date('Y-m-d H:i:s');
        $month->date_diff = 1;
        $month->xcycle_name = cycleName($month->xcycle_start);

        if (empty($dcId)) {

        }

        DB::beginTransaction();

        $dc = DB::table("xxdebt_category AS dc")
            ->where('dc.xdebt_category_id', $dcId)
            ->first();

        $unitList = DB::table('xxunit AS u')
            ->select('u.xunit_id', 'u.xarea', 'u.xresident')
            ->where('u.xbuilding_id', $user->building_id)
            ->when($debtor, function ($qur, $debtor) {
                $qur->whereIn('u.xunit_id', $debtor);
            })
            ->orderBy('u.xunit_id')
            ->get();

        $unitCount = $unitList->count();
        $areaSum = $unitList->sum('xarea');
        $residentCount = $unitList->sum('xresident');

        $splitType = '---';
        $unitList->each(function ($unit) use ($dc, $billFee, $splitTypeId, $unitCount, $areaSum, $residentCount, $month, &$splitType, $description) {

            switch ($splitTypeId) {
                case 2: // equal split
                    $unitDebt = $unitCount ? round($billFee / $unitCount, 2) : 0;
                    $splitType = 'بصورت مساوی بین واحدها';
                    break;
                case 3: // footage split
                    $unitDebt = $areaSum ? round($billFee * $unit->xarea / $areaSum, 2) : 0;
                    $splitType = 'بر اساس متراژ واحد';
                    break;
                case 4: // resident split
                    $unitDebt = $residentCount ? round($billFee * $unit->xresident / $residentCount, 2) : 0;
                    $splitType = 'بر اساس تعداد افراد';
                    break;
                default:
                    $unitDebt = 0;
            }

            if (!$unitDebt) return;

            // create xxunit_debt record
            $udId = DB::table('xxunit_debt')->insertGetId([
                'xunit_id' => $unit->xunit_id,
                'xdebt_category_id' => $dc->xdebt_category_id,
                'xcycle_detail_id' => 0,
                'xdebt_name' => $dc->xdebt_category_name,
                'xdebt_comments' => $description ?? $month->xcycle_name,
                'xdebt' => $unitDebt,
                'xdebt_start' => date('Y-m-d', strtotime($month->xcycle_start)) . ' ' . date('H:i:s'),
                'xdebt_end' => $month->xcycle_end,
            ]);

            $uu = Unit::subject(type: $dc->xdebtor_id == 1 ? 'resident' : 'owner', unitId: $unit->xunit_id);

            //todo: asset_insert($udId, 1, $dcId, "xxunit_debt", 1102, 11);
            if ($uu) {
                DB::table('xxuser_unit_debt')->insert([
                    'xuser_unit_id' => $uu->xuser_unit_id,
                    'xunit_debt_id' => $udId,
                    'xdebt_day' => $month->date_diff,
                    'xdebt_share' => $unitDebt,
                    'xfresh' => false,
                ]);

            } else {
                //todo: set_conflict_unknown_user_debt($udId, $unit->xunit_id, $month->xcycle_start, $month->xcycle_end)
            }

            Debt::setUnitDebtStatus($udId);
        });

        DB::commit();

        MessageTrait::sendToAdmins("قبض جدید: {$month->xcycle_name} - " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'message' => 'قبض با موفقیت ثبت شد',
            'bill_fee' => _C($billFee),
            'bill_title' => $dc->xdebt_category_name,
            'share_type' => $splitType,
            'download_link' => 'http://sharjmaster.com/xDer364jdo-sZk/mehr-1401-25463.pdf',
        ]);
    }

    ### update
    public function update(Request $request)
    {
        $user = authUser();
        $udId = $request->unit_debt_id;
        $unitDebt = abs($request->debt_fee);
        $debtName = $request->debt_name;
        $debtorId = $request->debtor_id == 1 ? 1 : 2;

        DB::beginTransaction();

        $unit = DB::table('xxunit AS u')
            ->select('ud.xunit_debt_id', 'dc.xdebtor_id', 'dc.xcycle_id', 'ud.xcycle_detail_id',
                'u.xunit_id', 'dc.xdebt_type', 'dc.xdebt_category_code', 'dc.xdebt_category_id')
            ->selectRaw('REPLACE(REPLACE(dcut.xdebt_formula, "[Area]", u.xarea), "[Residents]", u.xresident) AS unit_debt')
            ->join('xxdebt_category AS dc', 'u.xbuilding_id', 'dc.xbuilding_id')
            ->leftJoin('xxdebt_cat_unit_type AS dcut', 'dc.xdebt_category_id', 'dcut.xdebt_category_id')
            ->join('xxunit_debt AS ud', function ($q) {
                $q->on('u.xunit_id', 'ud.xunit_id');
                $q->on('dc.xdebt_category_id', 'ud.xdebt_category_id');
            })
            ->where('u.xbuilding_id', $user->building_id)
            ->where('ud.xunit_debt_id', $udId)
            ->first();

        // find type
        if ($unit->xdebt_category_code) {
            $type = $unit->xdebt_category_code;
        } elseif ($unit->xdebt_type == 1 && $unit->xdebtor_id == 1 && $unit->xcycle_id == 1) {
            $type = 'current';
        } elseif ($unit->xdebt_type == 1 && $unit->xdebtor_id == 2 && $unit->xcycle_id == 2) {
            $type = 'civil';
        } elseif ($unit->xdebt_type == 5) {
            $type = 'bill';
        }
        // update xxunit_debt
        $payload = [
            'xdebt' => $unitDebt,
        ];
        if ($type == 'etc') {
            if ($debtName) {
                $payload['xdebt_name'] = $debtName;
            }
            $payload['xdebt_category_id'] = DB::table('xxdebt_category')
                ->where('xbuilding_id', $user->building_id)
                ->where('xdebt_category_code', 'etc')
                ->where('xdebtor_id', $debtorId)
                ->value('xdebt_category_id');
        }
        DB::table('xxunit_debt')
            ->where('xunit_debt_id', $unit->xunit_debt_id)
            ->update($payload);
        // frm_unit_debt line 373
        // create date temporary table
        if ($type == 'current') {
            $month = DB::table('xxcycle_detail')
                ->selectRaw('*, DATEDIFF(xcycle_end, xcycle_start) + 1 AS date_diff')
                ->where('xcycle_detail_id', $unit->xcycle_detail_id)
                ->first();

            if (!$month) {
                throw new \Exception("invalid cycle_detail_id");
            }
        } else {
            $month = new \stdClass;
            $month->xcycle_start = $month->xcycle_end = date('Y-m-d H:i:s');
            $month->date_diff = 1;
            $month->xcycle_name = CalendarUtils::strftime("F-Y");
        }
        $dateTable = Cycle::createTempDate($month->xcycle_start, $month->xcycle_end);
        // find the unit resident
        $residentStat = Unit::residentStatus($unit->xunit_id, $dateTable, type: $type, debtorId: $debtorId);
        // insert
        foreach ($residentStat['resident_list'] as $uuId => $dateList) {
            // empty days
            if ($uuId == -1) {
                //todo: set_conflict_unknown_user_debt($udId, $unit->xunit_id, $month->xcycle_start, $month->xcycle_end)
                try {
                    Debt::clearUnfresUserUnitDebt($udId);
                    Debt::setUnitDebtStatus($udId);
                } catch (\Throwable $e) {
                    DB::rollBack();
                    continue;
                } // todo: add message
                DB::commit();
                continue;
            }
            // user_unit_debt_insert
            $uuDebt = DB::table('xxuser_unit_debt')
                ->where('xuser_unit_id', $uuId)
                ->where('xunit_debt_id', $udId);

            $payload = [
                'xuser_unit_id' => $uuId,
                'xunit_debt_id' => $udId,
                'xdebt_day' => count($dateList),
                'xdebt_share' => $unitDebt * count($dateList) / $month->date_diff,
                'xfresh' => true,
            ];
            $uudId = $uuDebt->value('xuser_unit_debt_id');
            if (!$uudId) {
                DB::table('xxuser_unit_debt')->insert($payload);
            // } elseif ($payload['xdebt_share'] == 0) {
            //     $uuDebt->delete();
            } else {
                $uuDebt->update($payload);
                Debt::reformatUserUnitDebt($uudId);
            }
        }

        try {
            Debt::clearUnfresUserUnitDebt($udId);
            Debt::setUnitDebtStatus($udId);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $e->getMessage();
        } // todo: add message
        DB::commit();

        MessageTrait::sendToAdmins("شارژ {$type}: {$month->xcycle_name} - " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'message' => 'بدهی با موفقیت به روز شد',
        ]);
    }

    ### delete
    public function delete(Request $request)
    {
        $user = authUser();
        $udIdList = (array)$request->unit_debt_id;

        DB::beginTransaction();

        try {
           Debt::deleteUnitDebt($user->building_id, $udIdList);
           DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'بدهی با موفقیت حذف شد',
        ]);
    }

    ### bulk delete
    public function bulk_delete(Request $request)
    {
        $user = authUser();
        $type = $request->type;
        $cdId = (int)$request->cycle_detail_id;
        $dcId = (int)$request->debt_category_id;
        $debtStart = $request->debt_start;

        DB::beginTransaction();

        try {
            if (!in_array($type, ['current', 'civil', 'bill'])) {
                throw new \Exception('Invalid type!');
            }

            if (
                ($type == 'current' && empty($cdId)) ||
                ($type == 'civil' && empty($debtStart)) ||
                ($type == 'bill' && (empty($debtStart) || empty($dcId)))
            ) {
                throw new \Exception('Validation Error!');
            }

            $udIdList = Debt::unitDebtList(buildingId: $user->building_id, debtType: $type, cycleDetailId: $cdId, debtCategoryId: $dcId, debtStart: $debtStart)
                ->select('ud.xunit_debt_id')
                ->groupBy('ud.xunit_debt_id')
                ->pluck('ud.xunit_debt_id')
                ->toArray();

            Debt::deleteUnitDebt($user->building_id, $udIdList);

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                // 'trace' => $e->getTrace(),
            ], 500);
        }
        // DB::rollBack();

        return response()->json([
            'status' => 'success',
            'message' => "عملیات حذف با موفقیت انجام شد",
            'deleted' => $udIdList,
        ]);

    }
}
