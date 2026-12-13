<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Resources\Credit;
use App\Resources\User;
use App\Traits\MessageTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class IncomeController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxincome AS i')
            ->select( 'us.xuser_id', 'us.xfull_name', 'i.xfee', 'i.xfee_date', 'rt.xreceipt_type', 'i.xincome_id')
            ->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'i.xreceipt_type_id')
            ->leftJoin('xxuser AS us', 'us.xuser_id', 'i.xuser_id')
            ->leftJoin('xxdebt_category AS dc', 'dc.xdebt_category_id', 'i.xdebt_category_id')
            ->where('i.xbuilding_id', $user->building_id)
            ->orderBy('i.xfee_date', 'DESC')
            ->get()
            ->map(function ($row) {
                $res = [
                    'icon' => 'User',
                    'color' => rangiRangi($row->xuser_id),
                    'income_id' => $row->xincome_id,
                    'user_id' => $row->xuser_id,
                    'name' => $row->xfull_name,
                    'fee' => _C($row->xfee),
                    'fee_date' => CalendarUtils::strftime("Y/m/d", strtotime($row->xfee_date)),
                    'receipt_type' => $row->xreceipt_type,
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

    ### store
    public function store(Request $request)
    {
        $user = authUser();

        $userId = $request->user_id;
        $uudIdList = $request->user_unit_debt_id ?? [];
        $fee = abs($request->fee);
        $feeDate = $request->fee_date;
        $receiptTypeId = $request->receipt_type_id;
        $receipt = $request->receipt;

        if (empty($request->ignore_validation)) {
            if (!$receiptTypeId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'نوع رسید انتخاب نشده است.',
                ], 500);
            }
            if (!$fee) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'مبلغ وارد نشده است.',
                ], 500);
            }
            if (!$feeDate) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'تاریخ وارد نشده است.',
                ], 500);
            }
        }

        DB::beginTransaction();
        $fund = DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->first();
        // save income
        $incomeId = null;
        if ($fee > 0) {
            $feeDate = $feeDate ? implode('-', CalendarUtils::toGregorian(...explode('/', $feeDate))) : date('Y-m-d');
            $incomeId = DB::table('xxincome')
                ->insertGetId([
                    'xbuilding_id' => $user->building_id,
                    'xuser_id' => $userId,
                    'xreceipt_type_id' => $receiptTypeId,
                    'xfund_id' => $fund->xfund_id,
                    'xfee' => $fee,
                    'xfee_date' => $feeDate,
                    'xreceipt' => $receipt,
                    'xcheck_id' => null,
                    'xdebt_category_id' => null,
                ]);
            // load all User Credits
            $creditTable[0] = [
                'xcredit' => $fee,
                'xincome_id' => $incomeId,
            ];
        }
        // calculate user credit
        $total = User::credit($userId) + $fee;

        if (empty($request->ignore_validation) && $fee == 0) {
            if ($total && empty($uudIdList)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'بدهی‌ای برای تسویه انتخاب نشده است.',
                ], 500);
            }
            if (!empty($feeDate)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'مبلغ وارد نشده است.',
                ], 500);
            }
        }

        DB::table('xxuser_credit')
            ->where('xuserid', $userId)
            ->where('xcredit', '>', 0)
            ->where('xreturn', 0)
            ->where('xdiscount', 0)
            ->orderBy('xuser_credit_id', 'ASC')
            ->get()
            ->each(function ($row) use (&$creditTable) {
                $creditTable[ $row->xuser_credit_id ] = [
                    'xcredit' => $row->xcredit,
                    'xincome_id' => $row->xincome_id,
                ];
            });

        if (empty($creditTable)) {
            return response()->json([
                'status' => 'error',
                'message' => 'موجودی برای تسویه وجود ندارد',
            ], 500);
        }
        // devide credit into user_unit_debts
        $uudList = [];
        DB::table('xxuser_unit_debt AS uud')
            ->select('uud.xuser_unit_debt_id', 'uud.xdebt_share', 'uu.xuser_unit_id', 'ud.xdebt_category_id',
                'dc.xdebt_category_name', 'cd.xcycle_name', 'u.xname')
            ->selectRaw('SUM(upd.xshare) AS paid')
            ->join('xxunit_debt AS ud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            ->join('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->leftJoin('xxdebt_category AS dc', 'dc.xdebt_category_id', 'ud.xdebt_category_id')
            ->leftJoin('xxuser_paid_detail AS upd', 'uud.xuser_unit_debt_id', 'upd.xuser_unit_debt_id')
            ->leftJoin('xxcycle_detail AS cd', 'cd.xcycle_detail_id', 'ud.xcycle_detail_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->where('uu.xuser_id', $userId)
            ->whereIn('uud.xuser_unit_debt_id', $uudIdList)
            ->groupBy('uud.xuser_unit_debt_id')
            ->get()
            ->each(function ($uud) use (&$uudList) {
                $uudList[ $uud->xuser_unit_debt_id ] = $uud;
            });

        // calculate share based on input order
        $comment = [];
        $debtTable = [];
        foreach ($uudIdList as $uudId) {
            $uud = $uudList[$uudId] ?? false;
            if (!$uud || $total <= 0) continue;
            // decrease previouse paid
            $uud->xdebt_share = max(0, $uud->xdebt_share - $uud->paid);
            if ($uud->xdebt_share == 0) {
                continue;
            }

            if ($uud->xdebt_share <= $total) {
                // Checkout all amount of this debt_share
                $debtTable[ $uud->xuser_unit_debt_id ] = [
                    'share' => $uud->xdebt_share,
                    'xuser_unit_id' => $uud->xuser_unit_id,
                    'xdebt_category_id' => $uud->xdebt_category_id,
                    'xdebt_category_name' => $uud->xdebt_category_name,
                    'xcycle_name' => $uud->xcycle_name ?? cycleName(time()),
                    'xname' => $uud->xname,
                    'xstatus' => 'F',
                ];
                $total -= $uud->xdebt_share;
            } else {
                // Checkout some of this debt_share amount
                $debtTable[ $uud->xuser_unit_debt_id ] = [
                    'share' => $total,
                    'xuser_unit_id' => $uud->xuser_unit_id,
                    'xdebt_category_id' => $uud->xdebt_category_id,
                    'xdebt_category_name' => $uud->xdebt_category_name,
                    'xcycle_name' => $uud->xcycle_name ?? cycleName(time()),
                    'xname' => $uud->xname,
                    'xstatus' => 'H',
                ];
                $total = 0;
            }
        }

        $usedCredit = 0;
        foreach ($debtTable as $uudId => $share) {
            foreach ($creditTable as $ucId => $credit) {
                if ($creditTable[$ucId]['xcredit'] <= 0 || $debtTable[$uudId]['share'] <= 0) {
                    //
                    continue;
                }
                // match credit and share
                if ($debtTable[$uudId]['share'] <= $creditTable[$ucId]['xcredit']) {
                    $creditTable[$ucId]['xcredit'] -= $debtTable[$uudId]['share'];
                    $paidShare = $debtTable[$uudId]['share'];
                    $debtTable[$uudId]['share'] = 0;
                    $creditTable[$ucId]['changed'] = true;
                } else {
                    $debtTable[$uudId]['share'] -= $creditTable[$ucId]['xcredit'];
                    $paidShare = $creditTable[$ucId]['xcredit'];
                    $creditTable[$ucId]['xcredit'] = 0;
                    $creditTable[$ucId]['changed'] = true;
                }
                // payd from credit
                if ($ucId) {
                    $usedCredit += $paidShare;
                }
                // update credit record
                // DB::table('xxuser_credit')
                //     ->where('xuser_credit_id', $ucId)
                //     ->update([
                //         'xcredit' => $credit['xcredit'],
                //     ]);

                // find previouse income / in user_paid_detail
                $updId = DB::table('xxuser_paid_detail')
                    ->where('xincome_id', $credit['xincome_id'])
                    ->where('xuser_unit_debt_id', $uudId)
                    ->value('xuser_paid_detail_id');

                $payload = [
                    'xincome_id' => $credit['xincome_id'],
                    'xuser_unit_id' => $share['xuser_unit_id'],
                    'xdebt_category_id' => $share['xdebt_category_id'],
                    'xuser_unit_debt_id' => $uudId,
                    'xshare' => $paidShare,
                    'xstatus' => $share['xstatus'],
                ];
                // set user_paid_detail
                if (!$updId) {
                    $updId = DB::table('xxuser_paid_detail')
                        ->insertGetId($payload);
                    //todo: asset_insert($credit['xincome_id'], 1, 0, 'xxuser_paid_detail', 1102, 11);

                    if ($ucId == 0) {
                        //todo: debt_insert($credit['xincome_id'], 'xuser_paid_debt_id', 2102, 21, $updId, $share['xdebt_category_id'])
                    }

                } else {
                    DB::table('xxuser_paid_detail')
                        ->where('xuser_paid_detail_id', $updId)
                        ->update($payload);

                    if ($ucId == 0) {
                        //todo: debt_insert($credit['xincome_id'], 'xuser_unit_debt_id', 2102, 21, $uudId, $share['xdebt_category_id'])
                    }
                }
                // create system comment
                //if ($credit['xincome_id'] == ($incomeId ?? null)) {
                    $comment[$uudId]['share'] = ($comment[$uudId]['share'] ?? 0) + $paidShare;
                    $comment[$uudId]['text'] = "{$share['xdebt_category_name']} {$share['xcycle_name']} / {$share['xname']}: " . _C($comment[$uudId]['share']);
                //}
                // next share if share == 0
                if ($debtTable[$uudId]['share'] == 0) {
                    break;
                }
            }
        }

        $comment = $comment ? implode("\n", Arr::pluck($comment, 'text')) : "پیش‌دریافت";

        if ($incomeId) {
            DB::table('xxincome')
                ->where('xincome_id', $incomeId)
                ->update([
                    'xsystem_comments' => $comment,
                ]);
        }

        foreach ($creditTable as $ucId => $credit) {
            if (!$ucId) {
                if ($credit['xcredit'] > 0) {
                    Credit::setUserCredit($userId, $credit['xincome_id'], $credit['xcredit']);
                }
                continue;
            }
            //todo: debt_insert($credit['xincome_id'], 'xxuser_credit', 2102, 21)

            if ($credit['xcredit'] == 0) {
                DB::table('xxuser_credit')
                    ->where('xuser_credit_id', $ucId)
                    ->delete();
                continue;
            }

            if ($credit['changed'] ?? false){
                DB::table('xxuser_credit')
                    ->where('xuser_credit_id', $ucId)
                    ->update([
                        'xcredit' => $credit['xcredit'],
                    ]);
            }
        }

        $name = DB::table('xxuser')
            ->where('xbuilding_id', $user->building_id)
            ->where('xuser_id', $userId)
            ->value('xfull_name');

        $receiptType = DB::table('xxreceipt_type')
            ->where('xreceipt_type_id', $receiptTypeId)
            ->value('xreceipt_type');

        DB::commit();

        MessageTrait::sendToAdmins("ثبت وصول درآمد: " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'message' => $request->success_message ?? 'وصول بدهی با موفقیت ثبت شد',
            'creditor' => _C($fee),
            'used_credit' => _C($usedCredit),
            'name' => $name,
            'receipt_type' => $receiptType,
            'receipt' => $receipt,
            'comment' => $comment,
            'income_id' => $incomeId,
            'download_link' => 'http://sharjmaster.com/xDer364jdo-sZk/mehr-1401-25463.pdf',
        ]);
    }

    public function delete(Request $request)
    {
        $user = authUser();
        $buildingId = $user->building_id;
        $incomeId = $request->income_id;

        $hasReeturn = DB::table('xxuser_credit AS uc')
            ->where('uc.xincome_id', $incomeId)
            ->where('uc.xreturn', '>', '0')
            ->exists();

        if ($hasReeturn) {
            return response()->json([
                'status' => 'error',
                'message' => 'این واریزی به دلیل داشتن عودت وجه قابل حذف نمی‌باشد. ابتدا قبض عودت وجه را حذف کنید.',
            ], 500);
        }

        DB::beginTransaction();

        DB::delete("
            DELETE upd
            FROM xxuser_paid_detail upd
            JOIN xxincome i ON (i.xincome_id = upd.xincome_id)
            WHERE i.xbuilding_id = ?
                AND i.xincome_id = ?
        ", [$buildingId, $incomeId]);

        DB::table('xxincome')
            ->where('xbuilding_id', $buildingId)
            ->where('xincome_id', $incomeId)
            ->delete();

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'سند واریزی با موفقیت حذف شد',
        ]);
    }
}
