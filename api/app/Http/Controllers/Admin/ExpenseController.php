<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends AccountSummaryController
{
    protected $model = Expense::class;
    protected $controllerName = 'expense';

    public function expand(Request $request)
    {
        $user = Auth::user();

        if (empty($user->building->show_expense_detail)) {
            return response()->json(['status' => 'error', 'message' => 'You do not have permission to view this page'], 403);
        }

        app()->setLocale($request->locale);

        $data = $this->model::select('expense_category_name', 'expense_fee', 'fund_fee', 'expense_date', 'fund_name',
            \DB::Raw('IFNULL(debt_category_name, "' . __('shm.field.other_incomes') . '") AS debt_category_name'))
            ->where('building_id', $user->building_id)
            ->where('expense_category_id', $request->expense_category_id)
            ->join('buildings', function($join) {
                $join->on('buildings.id', 'expenses.building_id')
                    ->where('expense_date', '>=', \DB::Raw('IFNULL(report_start_date, "1970-01-01")'));
            })
            ->get()
            ->map(function ($row) {
                $row->expense_date = $row->locale_expense_date;
                $row->expense_fee = _N($row->expense_fee);
                $row->fund_fee = _N($row->fund_fee);

                return $row;
            });
        
        return response()->json([
            'data' => $data
        ]);
    }

    protected function getHeader()
    {
        return [
            'expense_category_name' => __('shm.field.expense_category_name'),
            'expense_fee' => __('shm.field.expense_fee'),
            'fund_fee' => __('shm.field.fund_fee'),
            'expense_date' => __('shm.field.expense_date'),
            'fund_name' => __('shm.field.fund_name'),
            'debt_category_name' => __('shm.field.related_to'),
        ];
    }

}
