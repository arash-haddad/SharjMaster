<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountSummary;
use App\Models\DesktopVersion;
use App\Traits\Crypt;
use App\Traits\DB as DBTrait;
use App\Traits\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class OnlineIncomeController extends Controller
{
    use Crypt, Helper, DBTrait;

    public function index(Request $request)
    {
        $buildingId = $request->building_id;
        try {
            $this->checkSign($request, ['building_id']);
        } catch (Throwable $e) {
            abort(500, $e->getCode() . ': ' . $e->getMessage());
        }

        $list = DB::table('xxonline_income')
            ->where('xonline_income_status', 'paid')
            ->whereNull('xlocal_income_id')
            ->where('xbuilding_id', $buildingId)
            ->get();
        return response()->json($list, 200);
    }

    public function confirm(Request $request)
    {
        // update confirmed incomes

        $list = $request->online_income_id;
        try {
            $this->checkSign($request, ['building_id', 'xlocal_income_id']);
        } catch (Throwable $e) {
            abort(500, $e->getCode() . ': ' . $e->getMessage());
        }

        foreach ($list as $incomeId => $localId) {
            DB::table('xxonline_income')                
                ->where('xbuilding_id', $request->building_id)
                ->whereNull('xlocal_income_id')
                ->where('xonline_income_id', $incomeId)
                ->update([
                    'xlocal_income_id' => $localId,
                ]);
        }

        return response()->json([
            "status" => "success",
            "message" => "",
        ], 200);
    }

    public function settle(Request $request)
    {
        // todo: complete this
        return response()->json([
        ], 200);
    }

    public function store(Request $request)
    {
        $user = authUser();
        if ($request->getClientIp() != '37.114.207.182') {
            return response()->json([
                'message' => 'ساختمان شما به درگاه پرداخت متصل نمی‌باشد.',
                'data' => $request->getClientIp(),
            ], 500);
        }
        
        $uudId = $request->user_unit_debt_id_list ?? [-1];

        try {
            // $this->checkSign($request, $list);
        } catch (Throwable $e) {
            abort(500, $e->getCode() . ': ' . $e->getMessage());
        }

        DB::beginTransaction();

        $fee = AccountSummary::getDebt(
            $user->building_id,
            $user->local_user_id,
            $uudId,
        );
        $feeDate = date('Y-m-d H:i:s');
        $receiptNo = rand(1000000, 999999);

        $oiId = $this->randomId('xxonline_income');
        $data = [
            'xonline_income_id' => $oiId,
            'xbuilding_id' => $user->building_id,
            'xuser_id' => $user->id,
            'xlocal_user_id' => $user->local_user_id,
            'xlocal_income_id' => null,
            'xreceipt_type_id' => 7,
            'xfee' => $fee,
            'xfee_date' => $feeDate,
            'xmobile' => $user->mobile,
            'xreceipt' => $receiptNo,
            'xselected_user_unit_debt_id' => json_encode($uudId),
            'xonline_comment' => null,
            'xonline_income_status' => 'paid',
        ];

        DB::table('xxonline_income')
            ->insert($data);

        AccountSummary::query()
            ->where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->whereIn('index', $uudId)
            ->update([
                'online_income_id' => $oiId,
            ]);

        DB::commit();

        return response()->json([
            'message' => 'پرداخت با موفقیت انجام شد.',
        ], 200);
    }
}
