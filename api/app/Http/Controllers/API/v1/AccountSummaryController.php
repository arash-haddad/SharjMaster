<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountSummary;
use App\Models\Credit;
use Illuminate\Http\Request;

class AccountSummaryController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $credit = Credit::getCredit($user->building_id, $user->local_user_id);
        
        $list = AccountSummary::getDetailedList($user->building_id, $user->local_user_id);
        
        $remainSum = 0;
        foreach ($list as $row) {
            $remainSum += $row['remain'];
        }

        $header = [
            'unit_name' => __('shm.field.unit_name'),
            'block_name' => __('shm.field.block_name'),
            'floor_name' => __('shm.field.floor_name'),
            'debt_category_name' => __('shm.field.debt_category_name'),
            'locale_debt' => __('shm.field.debt'),
            'locale_paid' => __('shm.field.paid'),
            'locale_remain' => __('shm.field.remain'),
        ];

        $detail = [
            "cycle_name" => __('shm.field.cycle_name'),
            "debt_day" => __('shm.field.debt_day'),
            "locale_debt" => __('shm.field.debt'),
            "locale_paid" => __('shm.field.paid'),
            "locale_remain" => __('shm.field.remain'),
            "create_date" => __('shm.field.create_date'),
        ];

        return response()->json([
            'status' => 'success',
            'remain_sum' => _R($remainSum),
            'locale_remain_sum' => _C($remainSum),
            'credit' => _R($credit),
            'locale_credit' => _C($credit),
            'header' => $header,
            'detail_header' => $detail,
            'list' => $list,
        ]);
    }

    ### detail
    public function detail(Request $request)
    {
        $user = authUser();

        $credit = Credit::getCredit($user->building_id, $user->local_user_id);

        $remainSum = 0;
        $data = AccountSummary::select('id', 'debt_category_name', 'cycle_name', 'debt_day', 'debt', 'paid', 'remain', 'create_date')
            ->where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->where('unit_id', $request->unit_id)
            ->where('debt_category_id', $request->debt_category_id)
            ->where('remain', '>', 0)
            ->orderBy('debt_start')
            ->get()
            ->map(function ($row) use (&$remainSum) {
                $remainSum += $row->remain;
                $row->locale_debt = _C($row->debt);
                $row->locale_paid = _C($row->paid);
                $row->locale_remain = _C($row->remain);
                $row->create_date = $row->locale_create_date;

                return $row;
            });

        $header = [
            //"debt_category_name" => __('shm.field.debt_category_name'),
            "cycle_name" => __('shm.field.cycle_name'),
            "debt_day" => __('shm.field.debt_day'),
            "locale_debt" => __('shm.field.debt'),
            "locale_paid" => __('shm.field.paid'),
            "locale_remain" => __('shm.field.remain'),
            "create_date" => __('shm.field.create_date'),
        ];

        return response()->json([
            'status' => 'success',
            'remain_sum' => $remainSum,
            'locale_remain_sum' => _C($remainSum),
            'header' => $header,
            'data' => $data,
        ]);
    }
}
