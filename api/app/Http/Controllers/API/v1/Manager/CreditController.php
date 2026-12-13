<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Helpers\Math;
use App\Http\Controllers\Controller;
use App\Resources\Credit;
use App\Resources\User;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class CreditController extends Controller
{
    use Math;

    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxuser_credit AS uc')
            ->select('us.xuser_id', 'us.xfull_name')
            ->selectRaw('SUM(xcredit) AS credit_sum')
            ->join('xxuser AS us', 'us.xuser_id', 'uc.xuserid')
            ->join('xxincome AS i', 'i.xincome_id', 'uc.xincome_id')
            ->where('us.xbuilding_id', $user->building_id)
            ->where('uc.xcredit', '>', 0)
            ->where('uc.xreturn', 0)
            ->where('uc.xdiscount', 0)
            ->whereRaw('IFNULL(i.xconfirm, 1) = 1')
            ->groupBy('us.xuser_id')
            ->get()
            ->map(function ($row) {
                $res = [
                    'icon' => 'TargetMoney',
                    'color' => '#00CFE8',
                    'user_id' => $row->xuser_id,
                    'full_name' => $row->xfull_name,
                    'credit' => $row->credit_sum,
                    'locale_credit' => _C($row->credit_sum),
                ];
                return $res;
            })
            ->toArray();

        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'list' => $data ?: null,
            ],
        ]);
    }

    ### checkout
    public function checkout(Request $request)
    {
        $request->merge([
            "fee" => 0,
            "fee_date" => null,
            "receipt_type_id" => null,
            "receipt" => null,
            "success_message" => 'بدهی‌های انتخاب شده با بستانکاری تسویه شدند.',
            // "user_unit_debt_id" => $request->user_unit_debt_id ?? [],
            "ignore_validation" => true,
        ]);

        $incomeController = new IncomeController();
        return $incomeController->store($request);
    }

    ### refund
    public function refund(Request $request)
    {
        $user = authUser();
        $userId = $request->user_id;
        $rtId = $request->receipt_type_id;
        $exDate = CalendarUtils::toGregorianDate(...preg_split('/[^\d]+/', $request->refund_date, 3, PREG_SPLIT_NO_EMPTY))->format('Y-m-d');

        $credit = User::credit($userId, $user->building_id);

        if ($credit <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'ساکن فوق بستانکاری ندارد',
            ], 500);
        }
        DB::beginTransaction();

        $selectedUser = UserModel::where('id', $userId)
            ->where('building_id', $user->building_id)
            ->first();

        $fundId = DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->value('xfund_id');

        $exId = DB::table('xxexpense')
            ->insertGetId([
                'xbuilding_id' => $user->building_id,
                'xfund_id' => $fundId,
                'xexpense_category_id' => 1,
                'xbuilding_staff_id' => null,
                'xproperty_id' => null,
                'xexpense_check_id' => null,
                'xreceipt_type_id' => $rtId,
                'xexpense_comments' => 'عودت وجه',
                'xexpense_name' => 'عودت وجه به ' . $selectedUser->name,
                'xexpense_fee' => $credit,
                'xexpense_date' => $exDate,
                'xcreate_date' => date('Y-m-d'),
                'xuser_id' => $userId,
                'xexpense' => 0,
                'xpayment' => 1,
            ]);

        DB::table('xxuser_credit')
            ->where('xuserid', $userId)
            ->where('xcredit', '>', 0)
            ->where('xreturn', 0)
            ->update([
                'xexpense_id' => $exId,
                'xreturn' => DB::raw('xcredit'),
                'xcredit' => 0,
            ]);

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'مبلغ ' . _C($credit) . ' عودت داده شد',
        ]);
    }
}
