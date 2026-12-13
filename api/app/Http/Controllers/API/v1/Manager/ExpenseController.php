<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Traits\MessageTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class ExpenseController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();
        $expenseId = $request->expense_id;

        $data = DB::table('xxexpense AS e')
            ->select('e.xexpense_category_id', 'e.xreceipt_type_id', 'e.xexpense_id', 'ec.xexpense_category_name', 'e.xexpense_name', 'rt.xreceipt_type',
                'e.xexpense_date', 'e.xexpense_fee', 'e.xexpense_receipt')
            ->join('xxexpense_category AS ec', 'ec.xexpense_category_id', 'e.xexpense_category_id')
            ->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'e.xreceipt_type_id')
            ->where('e.xbuilding_id', $user->building_id)
            ->when($expenseId, function ($q, $expenseId) {
                $q->where('e.xexpense_id', $expenseId);
            })
            ->orderBy('e.xcreate_date', 'DESC')
            ->get()
            ->map(function ($row) {
                $res = [
                    'icon' => 'TargetMoney',
                    'color' => rangiRangi($row->xexpense_id),
                    'receipt_type_id' => $row->xreceipt_type_id,
                    'expense_category_id' => $row->xexpense_category_id,
                    'expense_category_name' => $row->xexpense_category_name,
                    'expense_id' => $row->xexpense_id,
                    'expense_name' => $row->xexpense_name,
                    'receipt_type' => $row->xreceipt_type,
                    'cycle_name' => cycleName($row->xexpense_date),
                    'expense_fee' => $row->xexpense_fee,
                    'locale_expense_fee' => _C($row->xexpense_fee),
                    'expense_date' => $row->xexpense_date,
                    'locale_expense_date' => _D($row->xexpense_date, format: 'Y/m/d'),
                    'receipt_number' => $row->xexpense_receipt,

                    // todo: add more detail like comment and date
                ];

                return $res;
            });

        return response()->json([
            'status' => 'success',
            'expense_list' =>$data,
        ]);
    }

    ### expense_name / expense_category
    public function expense_name(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxexpense_category')
            ->where('xbuilding_id', $user->building_id)
            ->orderBy('xexpense_category_id')
            ->pluck('xexpense_category_name', 'xexpense_category_id');

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ]);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();

        $expenseDate = $request->expense_date;
        $expenseDateG = implode('-', CalendarUtils::toGregorian(...explode('/', $expenseDate)));
        $expenseFee = abs(preg_replace('/[^\d]+/', '', $request->expense_fee));
        $expenseName = $request->expense_name;
        $expenseCategoryId = $request->expense_category_id;
        $receiptTypeId = $request->receipt_type_id;
        $receiptNumber = $request->receipt_number ?? 0;

        $exId = $request->expense_id;
        
        DB::beginTransaction();

        $fund = DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->first();

        // save income
        if ($expenseFee <= 0) {
            response()->json([
                'status' => 'error', 
                'message' => 'هزینه نمی‌تواند صفر باشد. لطفا عدد درست را ثبت کنید.',
            ], 500);
        }

        $payload = [
            'xbuilding_id' => $user->building_id,
            'xfund_id' => $fund->xfund_id,
            'xexpense_category_id' => $expenseCategoryId,
            'xbuilding_staff_id' => null,
            'xuser_id' => null,
            'xproperty_id' => null,
            'xexpense_check_id' => null,
            'xreceipt_type_id' => $receiptTypeId,
            'xexpense_name' => $expenseName,
            'xexpense_fee' => $expenseFee,
            'xexpense_receipt' => $receiptNumber,
            'xexpense_date' => $expenseDateG,
            'xexpense_comments' => null,
            'xexpense' => 1,
            'xpayment' => 1,
        ];

        if ($exId) {
            DB::table('xxexpense')
                ->where('xexpense_id', $exId)
                ->where('xbuilding_id', $user->building_id)
                ->update($payload);
        } else {
            $exId = DB::table('xxexpense')
                ->insertGetId($payload);
        }
        
        $agId = DB::table('xxexpense_category')
            ->where('xbuilding_id', $user->building_id)
            ->where('xexpense_category_id', $expenseCategoryId)
            ->value('xaccount_general_id');
        // asset_inser($exId, 7, 0, 'xepense_full', $agId, 61, 6);

        $receiptType = DB::table('xxreceipt_type')
            ->where('xreceipt_type_id', $receiptTypeId)
            ->value('xreceipt_type');
            
        DB::commit();

        MessageTrait::sendToAdmins("ثبت هزینه: " . $user->mobile);

        return response()->json([
            'status' => 'success', 
            'message' => 'هزینه با موفقیت ثبت شد',
            'expense_date' => $expenseDate,
            'expense_fee' => _C($expenseFee),
            'expense_name' => $expenseName,
            'receipt_type' => $receiptType,
            'receipt_number' => $request->receipt_number,
            'download_link' => 'http://sharjmaster.com/xDer364jdo-sZk/mehr-1401-25463.pdf',
        ]);
    }

    ### delete
    public function delete(Request $request)
    {
        $user = authUser();

        $exId = $request->expense_id;
        
        DB::beginTransaction();

        $exp = DB::table('xxexpense')
            ->where('xexpense_id', $exId)
            ->where('xbuilding_id', $user->building_id)
            ->first();

        if (empty($exp)) {
            return response()->json([
                'status' => 'error', 
                'message' => 'رکورد مورد نظر یافت نشد',
            ], 404);
        }

        DB::table('xxexpense')
            ->where('xexpense_id', $exId)
            ->where('xbuilding_id', $user->building_id)
            ->delete();
        // xxasset_delete($exId, 'xxexpense')
        
        DB::table('xxpayment_expense')
            ->where('xpayment_id', $exId)
            ->delete();
        
        if ($exp->xexpense_category_id == 1) {
            DB::table('xxuser_credit')
                ->where('xexpense_id', $exId)
                ->update([
                    'xcredit' => DB::raw('xcredit + xreturn'),
                ]);
            
            DB::table('xxuser_credit AS uc')
                ->select('uc.*', 'upd.xuser_paid_detail_id')
                ->leftJoin('xxuser_paid_detail AS upd', 'upd.xincome_id', 'uc.xincome_id')
                ->where('uc.xexpense_id', $exId)
                ->get()
                ->each(function ($row) {
                    // xxdebt_insert($row->xincome_id, 'xxuser_credit', 2102, 21, 2, $row->xuser_paid_detail_id);
                });

            DB::table('xxuser_credit')
                ->where('xexpense_id', $exId)
                ->update([
                    'xreturn' => 0,
                    'xexpense_id' => null,
                ]);
        }

        DB::commit();
        
        return response()->json([
            'status' => 'success', 
            'message' => 'هزینه با موفقیت حذف شد',
        ]);
    }

    ### expense_category_store
    public function expense_category_store(Request $request)
    {
        $user = authUser();
        $exId = intval($request->expense_category_id) ?: null;

        $payload = [
            'xbuilding_id' => $user->building_id,
            'xdebt_category_id' => $request->debt_category_id,
            'xexpense_category_name' => $request->expense_category_name,
        ];
        if ($exId) {
            $res = DB::table('xxexpense_category')
                ->where('xbuilding_id', $user->building_id)
                ->where('xexpense_category_id', $exId)
                ->update($payload);
        } else {
            $res = DB::table('xxexpense_category')
                ->insert($payload);
        }

        return response()->json([
            'status' => $res ? 'success' : 'error',
            'message' => $res ? 'ثبت با موفقیت انجام شد.' : 'عملیات ثبت با مشکل مواجه شد!',
        ], $res ? 200: 500);
    }

    ### expense_category_delete
    public function expense_category_delete(Request $request)
    {
        $user = authUser();
        $exId = intval($request->expense_category_id) ?: null;

        $res = false;
        if ($exId) {
            try {
                $res = DB::table('xxexpense_category')
                    ->where('xbuilding_id', $user->building_id)
                    ->where('xexpense_category_id', $exId)
                    ->delete();
            } catch (\Throwable $e) {
                $res = false;
            }
        }

        return response()->json([
            'status' => $res ? 'success' : 'error',
            'message' => $res ? 'رکورد با موفقیت حذف شد.' : 'به دلیل وجود این سرفصل در اسناد مالی، امکان حذف وجود ندارد',
        ], $res ? 200: 500);
    }
}
