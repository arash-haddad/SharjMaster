<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $list = [];
        Expense::getResource()
            ->addSelect('expense_name', 'expense_fee', 'fund_fee', 'expense_date')
            ->where('building_id', $user->building_id)
            ->groupBy('expenses.id')
            ->orderBy('expense_date', 'DESC')
            ->orderBy('expenses.id', 'DESC')
            ->get()
            ->each(function ($row) use (&$list) {
                
                if (!empty($list[$row->expense_category_id])) {
                    $list[$row->expense_category_id]['expense_fee_sum'] += $row->expense_fee_sum;
                    $list[$row->expense_category_id]['fund_fee_sum'] += $row->fund_fee_sum;
                    $list[$row->expense_category_id]['locale_expense_fee_sum'] = _C($list[$row->expense_category_id]['expense_fee_sum']);
                    $list[$row->expense_category_id]['locale_fund_fee_sum'] = _C($list[$row->expense_category_id]['fund_fee_sum']);
                }

                if (empty($list[$row->expense_category_id])) {
                    $list[$row->expense_category_id] = [
                        "expense_category_id" => $row->expense_category_id,
                        "expense_category_name" => $row->expense_category_name,
                        "expense_fee_sum" => _R($row->expense_fee_sum),
                        "fund_fee_sum" => _R($row->fund_fee_sum),
                        "related_to" => $row->related_to,
                        "locale_expense_fee_sum" => _C($row->expense_fee_sum),
                        "locale_fund_fee_sum" => _C($row->fund_fee_sum),
                        "locale_remain_sum" => _C(max(0, $row->expense_fee_sum - $row->fund_fee_sum)),
                        "detail" => [],
                    ];
                }
                $list[$row->expense_category_id]['detail'][] = [
                    'expense_name' => $row->expense_name,
                    'expense_fee' => _R($row->expense_fee),
                    'fund_fee' => _R($row->fund_fee),
                    'locale_expense_fee' => _C((float)$row->expense_fee),
                    'locale_fund_fee' => _C((float)$row->fund_fee),
                    'expense_date' => $row->expense_date,
                    'locale_expense_date' => _D($row->expense_date),
                ];
            });
        foreach ($list as &$row) {
            $row['expense_fee_sum'] = _R($row['expense_fee_sum']);
            $row['fund_fee_sum'] = _R($row['fund_fee_sum']);
        }
        //getList($user->building_id);
        $header = [
            'expense_category_name' => __('shm.field.expense_category_name'),
            'locale_expense_fee_sum' => __('shm.field.expense_fee_sum'),
            'locale_fund_fee_sum' => __('shm.field.fund_fee_sum'),
            'locale_remain_sum' => __('shm.field.remain'),
            // 'related_to' => __('shm.field.related_to'),
        ];

        return response()->json([
            'status' => 'success',
            'header' => $header,
            'list' => array_values($list),
        ]);
    }

    ### detail
    public function detail(Request $request)
    {
        $user = authUser();

        $title = Expense::getList($user->building_id, 'expense_category_id', $request->expense_category_id)[0] ?? [];                                                                                                                                                                                                       
        $data = Expense::select('expense_name', 'expense_fee', 'fund_fee', 'expense_date')
            ->where('building_id', $user->building_id)
            ->where('expense_category_id', '=', $request->expense_category_id)
            ->where('expense_date', '>=', $user->building->report_start_date ?: "1970-01-01")
            ->get()
            ->map(function ($row) {
                $row->locale_expense_fee = _C($row->expense_fee);
                $row->locale_fund_fee = _C($row->fund_fee);

                return $row;
            });

        $header = [
            "expense_name" => __('shm.field.expense_category_name'),
            "locale_expense_fee" => __('shm.field.expense_fee'),
            "locale_fund_fee" => __('shm.field.fund_fee'),
            //"related_to" => __('shm.field.related_to'),
        ];

        return response()->json([
            'status' => 'success',
            'title' => $title,
            'header' => $header,
            'data' => $data,
        ]);
    }
}
