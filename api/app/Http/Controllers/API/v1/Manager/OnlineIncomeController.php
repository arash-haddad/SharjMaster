<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Models\AccountDetail;
use App\Models\AccountSummary;
use App\Resources\User;
use App\Traits\Crypt;
use App\Traits\DB as DBTrait;
use App\Traits\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Arr;

class OnlineIncomeController extends Controller
{
    use Crypt, Helper, DBTrait;

    public function index(Request $request)
    {
        $user = authUser();
        
        $list = DB::table('xxonline_income AS oi')
            ->join('xxuser AS us', 'us.xuser_id', 'oi.xuser_id')
            ->join('xxreceipt_type AS rt', 'rt.xreceipt_type_id', 'oi.xreceipt_type_id')
            ->where('oi.xbuilding_id', $user->building_id)
            // ->where('oi.xonline_income_id', $oiId)
            ->where('oi.xonline_income_status', 'paid')
            ->whereNull('oi.xlocal_income_id')
            ->get()
            ->map(function ($row) {
                $credit = User::credit($row->xuser_id);
                $res = [
                    'user_id' => $row->xuser_id,
                    'full_name' => $row->xfull_name,
                    'cycle_name' => cycleName($row->xfee_date),
                    'receipt_type' => $row->xreceipt_type,
                    'online_income_id' => $row->xonline_income_id,
                    'fee' => $row->xfee,
                    'locale_fee' => _C($row->xfee),
                    'fee_date' => $row->xfee_date,
                    'locale_fee_date' => _D($row->xfee_date, 'Y/m/d'),
                    'receipt' => $row->xreceipt,
                    'selected_user_unit_debt_id' => json_decode($row->xselected_user_unit_debt_id),
                    'online_comment' => $row->xonline_comment,
                    'online_income_status' => $row->xonline_income_status,
                    'credit' => $credit,
                    'locale_credit' => _C($credit),
                    'icon' => 'full-check',
                    'color' => rangiRangi($row->xuser_id),
                ];
                return $res;
            });
        
        return response()->json([
            "status" => 'ok',
            "list" => $list,
        ], 200);
    }

    public function verify(Request $request)
    {
        $user = authUser();
        $oiId = $request->online_income_id;
         
        DB::beginTransaction();

        $oi = DB::table('xxonline_income AS oi')
            ->where('oi.xbuilding_id', $user->building_id)
            ->where('oi.xonline_income_id', $oiId)
            ->where('xonline_income_status', 'paid')
            ->first();

        try {
            if (empty($oi)) {
                throw new \Exception("پرداخت فوق یافت نشد.");
            }
            // already verified
            if ($oi->xlocal_income_id) {
                return response()->json([
                    "status" => 'ok',
                    "message" => 'پرداخت با موفقیت تایید شد.',
                ], 200);
            }

            $payload = [
                "user_id" => $oi->xuser_id,
                "fee" => $oi->xfee,
                "fee_date" => _D($oi->xfee_date, 'Y/m/d'),
                "receipt_type_id" => 7,
                "receipt" => 'پرداخت از اپلیکیشن',
                "user_unit_debt_id" => Arr::flatten($request->user_unit_debt_id),
            ];
            $request->merge($payload);

            $incomeController = new IncomeController();
            $res = $incomeController->store($request);
            $data = (array)$res->getData(true, 2);
            $incomeId = $data['income_id'] ?? null;

            if ($incomeId) {
                DB::table('xxonline_income')
                    ->where('xbuilding_id', $user->building_id)
                    ->where('xonline_income_id', $oiId)
                    ->where('xonline_income_status', 'paid')
                    ->whereNull('xlocal_income_id')
                    ->update([
                        'xlocal_income_id' => $incomeId,
                    ]);
            }

            AccountSummary::query()
                ->where('building_id', $user->building_id)
                ->where('online_income_id', $oiId)
                ->update([
                    'online_income_id' => null,
                ]);

            AccountDetail::query()
                ->where('building_id', $user->building_id)
                ->where('online_income_id', $oiId)
                ->delete();

            DB::commit();

        } catch (\Exception $e) {
            
            return response()->json([
                "status" => 'error',
                "message" => $e->getMessage(),
            ], 500);
        }

        return $res ?? null;
    }

    public function settle(Request $request)
    {
        // todo: complete this set xlocal_income_id - calls from desktop app
        return response()->json([
        ], 200);
    }

    public function detail(Request $request)
    {
       // todo: chack this its may be not usable http://manager.sharjmaster.com/online-payments
        return response()->json([
        ], 200);
    }
}
