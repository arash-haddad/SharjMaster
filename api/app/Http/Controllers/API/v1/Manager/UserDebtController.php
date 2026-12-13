<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Resources\Credit;
use App\Resources\Debt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserDebtController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();
        $search = $request->search;
        $allUsers = $request->all_users;

        // $updsSum = Debt::userPaidDetialQuery();

        $data = DB::table('xxuser_unit AS uu')
            ->select('us.xuser_id', 'us.xfull_name', 'us.xmobile' /* 'rt.xreceipt_type' */)
            ->selectRaw('SUM(IFNULL(xdebt_share, 0) - IFNULL(uud.xuser_paid, 0)) AS remain')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->when($allUsers, function ($qur) {
                $qur->leftJoin('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id');
            }, function ($qur) {
                $qur->join('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id');
            })
            //->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'i.xreceipt_type_id')
            // ->leftJoin(DB::raw("({$updsSum}) AS puud"), 'uud.xuser_unit_debt_id', 'puud.xuser_unit_debt_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->when($search, function ($qur, $s) {
                $qur->where(function ($qqq) use ($s) {
                    $qqq->where('us.xfull_name', 'LIKE', "%{$s}%")
                        ->orWhere('u.xname', 'LIKE', "%{$s}%");
                });
            })
            ->groupBy('us.xuser_id')
            ->having('remain', '>', 0)
            ->orderBy('remain', 'DESC')
            ->get()
            ->map(function ($row) {
                $res = [
                    'icon' => 'User',
                    'color' => rangiRangi($row->xuser_id),
                    'user_id' => $row->xuser_id,
                    'name' => $row->xfull_name,
                    'mobile' => $row->xmobile,
                    'debt' => _C($row->remain ?? 0),
                    // 'receipt_type' => $row->xreceipt_type,
                ];
                return $res;
            });

        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'icon' => 'Paper',
                'color' => '#00CFE8',
                'list' => $data,
            ],
        ]);
    }

    ### detail
    public function detail(Request $request)
    {
        $user = authUser();
        // load data with user_id
        $userId = $request->user_id;

        $unitData = DB::table('xxuser_unit AS uu')
            ->select('us.xuser_id AS user_id', 'us.xfull_name AS full_name', 'u.xunit_id AS unit_id', 'u.xname AS unit_name')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->where('us.xbuilding_id', $user->building_id)
            ->where('us.xuser_id', $userId)
            ->get();

        if (empty($unitData)) {
            return response()->json([
                'status' => 'error',
                'message' => 'اطلاعات کاربر یافت نشد',
            ]);
        }

        $userInfo = $unitData->first();

        $remain = Debt::remain($userId);

        $credit =  Credit::getUserCredit($userId);

        return response()->json([
            'status' => 'success',
            'user_info' => [
                'icon' => 'User',
                'color' => rangiRangi($userId),
                'user_id' => $userId,
                'name' => $userInfo->full_name ?? '',
            ],
            'unit_list' => $unitData,
            'user_credit' => [
                'icon' => 'Money',
                'color' => '#28C76F',
                'title' => 'بستانکاری',
                'value' => _C($credit),
            ],
            'user_debt' => [
                'icon' => 'Money',
                'color' => '#EA5455',
                'title' => 'مانده بدهی',
                'value' => _C($remain),
            ],
        ]);
    }

    ### account_detail
    public function account_detail(Request $request)
    {
        $user = authUser();
        $userId = $request->user_id;
        $locale = app()->currentLocale() ?? 'fa';

        $returnMoney = DB::table('xxuser_credit AS uc')
            ->select('e.xexpense_id AS xuser_unit_debt_id', DB::raw('NULL AS xcycle_name'), 'e.xexpense_date AS xdebt_start',
                'e.xcreate_date', 'rt.xreceipt_type AS xdebt_name')
            ->selectRaw('-e.xexpense_fee AS debt_share, NULL AS xunit_name, 1 AS type')
            ->join('xxexpense AS e', 'e.xexpense_id', 'uc.xexpense_id')
            ->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'e.xreceipt_type_id')
            ->join('xxuser AS us', 'us.xuser_id', 'e.xuser_id')
            ->whereRaw('us.xbuilding_id = ' . (int)$user->building_id)
            ->whereRaw('us.xuser_id = ' . (int)$userId);

        $income = DB::table('xxincome AS i')
            ->select('i.xincome_id AS xuser_unit_debt_id', DB::raw('NULL AS xcycle_name'), 'i.xfee_date AS xdebt_start',
                'i.xcreate_date', 'rt.xreceipt_type AS xdebt_name')
            ->selectRaw('i.xfee AS debt_share, NULL AS xunit_name, 2 AS type')
            ->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'i.xreceipt_type_id')
            ->whereRaw('i.xbuilding_id = ' . (int)$user->building_id)
            ->whereRaw('i.xuser_id = ' . (int)$userId);

        $data = DB::table('xxuser_unit AS uu')
            ->select('uud.xuser_unit_debt_id', 'cd.xcycle_name', 'ud.xdebt_start',
                'uud.xcreate_date', 'ud.xdebt_name')
            ->selectRaw('-uud.xdebt_share AS debt_share, u.xname AS xunit_name, 3 AS type')
            ->join('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxunit_debt AS ud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->where('uu.xuser_id', $userId)
            ->unionAll($returnMoney)
            ->unionAll($income)
            ->orderBy('xcreate_date', 'DESC')
            ->get()
            ->map(function ($row) use ($locale) {
                if ($row->type == 1) {
                    $title = "عودت وجه / " . cycleName($row->xdebt_start);
                    $subTitle = $row->xdebt_name;
                } elseif ($row->type == 2) {
                    $title = "پرداخت وجه / " . _D($row->xdebt_start);
                    $subTitle = $row->xdebt_name;
                } else {
                    $title = "{$row->xdebt_name} / {$row->xcycle_name}";
                    $subTitle = $row->xunit_name;
                }
                $res = [
                    'icon' => 'credit-card',
                    'color' => rangiRangi($row->xuser_unit_debt_id),
                    'debt_name' => $title,
                    'cycle_name' => $subTitle,
                    'amount' => ($row->debt_share >= 0 && $locale == 'fa') ? preg_replace('/\s+﷼/u', '+ ﷼', _C($row->debt_share)) : _C($row->debt_share),
                    'amount_color' => $row->debt_share < 0 ? "#EA5455" : "#28C76F",
                    'create_date' => $row->xcreate_date,
                ];
                return $res;
            });

        return response()->json([
            'status' => 'success',
            'icon' => 'line-chart',
            'color' => '#00CFE8',
            'list' => $data,
        ]);
    }

    ### user_unit_debt
    public function user_unit_debt(Request $request)
    {
        $user = authUser();
        $userId = $request->user_id;
        $unitId = $request->unit_id;
        $firstDocument = $request->first_document;

        // $updsSum = Debt::userPaidDetialQuery();

        $data = DB::table('xxuser_unit AS uu')
            ->select('us.xuser_id', 'u.xunit_id', 'uu.xuser_unit_id', 'us.xfull_name', 'us.xmobile', 'uud.xuser_unit_debt_id', 'u.xname', 'cd.xcycle_name', 'ud.xcreate_date')
            ->selectRaw('IF(dc.xdebt_category_code = "etc", ud.xdebt_name, dc.xdebt_category_name) AS xdebt_name')
            ->selectRaw('IFNULL(SUM(uud.xdebt_share), 0) - IFNULL(SUM(uud.xuser_paid), 0) AS remain')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->leftJoin('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->leftJoin('xxunit_debt AS ud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id')
            // ->leftJoin(DB::Raw("($updsSum) AS upds"), 'uud.xuser_unit_debt_id', 'upds.xuser_unit_debt_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->where('uu.xuser_id', $userId)
            ->when($unitId, function ($q, $unitId) {
                $q->where('u.xunit_id', $unitId);
            })
            ->when($firstDocument, function ($q) {
                $q->leftJoin('xxdebt_category AS dc', function ($q) {
                    $q->on('dc.xdebt_category_id', 'ud.xdebt_category_id');
                    $q->where('dc.xdebt_category_code', 'first_document');
                });
            }, function ($q) {
                $q->leftJoin('xxdebt_category AS dc', 'dc.xdebt_category_id', 'ud.xdebt_category_id');
                $q->having('remain', '>', 0);
            })
            ->groupBy('uud.xuser_unit_debt_id')
            ->orderBy('dc.xdebt_category_id', 'ASC')
            ->orderBy('ud.xcreate_date', 'ASC')
            ->get()
            ->map(function ($row) {
                $res = [
                    'user_id' => $row->xuser_id,
                    'unit_id' => $row->xunit_id,
                    'user_unit_id' => $row->xuser_unit_id,
                    'user_unit_debt_id' => $row->xuser_unit_debt_id,
                    'full_name' => $row->xfull_name,
                    'mobile' => $row->xmobile,
                    'icon' => 'credit-card',
                    'color' => rangiRangi($row->xuser_unit_debt_id),
                    'debt_name' => $row->xname . ' / ' . $row->xdebt_name,
                    'cycle_name' => $row->xcycle_name ?? cycleName($row->xcreate_date),
                    'remain' => round($row->remain, 2),
                    'locale_remain' => _C($row->remain),
                ];

                return $res;
            });

        $credit = $userId ? Credit::getUserCredit($userId) : 0;
        $debt = $unitId ? Debt::firstDocument($userId, $unitId) : 0;

        return response()->json([
            'status' => 'success',
            'icon' => 'line-chart',
            'color' => '#00CFE8',
            'user_debt' => $debt ?? 0,
            'locale_user_debt' => _C($debt ?? 0),
            'user_credit' => $credit ?? 0,
            'locale_user_credit' => _C($credit ?? 0),
            'list' => $data,
        ]);
    }

    public function first_document_count(Request $request)
    {
        $user = authUser();
        $userId = $request->user_id;
        $unitId = $request->unit_id;

        $count = DB::table('xxfirst_document AS fd')
            ->leftJoin('xxdebt_category AS dc', 'dc.xdebt_category_id', 'fd.xdebt_category_id')
            ->when($userId, function ($q, $userId) {
                $q->where('fd.xuser_id', $userId);
            })
            ->when($unitId, function ($q, $unitId) {
                $q->where('fd.xunit_id', $unitId);
            })
            ->where('xdebt_category_code', 'first_document')
            ->where('dc.xbuilding_id', $user->buildingId)
            ->count();

        return response()->json([
            'status' => 'ok',
            'count' => $count,
        ]);
    }

}
