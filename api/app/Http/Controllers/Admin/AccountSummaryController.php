<?php

namespace App\Http\Controllers\Admin;

#use App\Http\Controllers\Controller;
use App\Http\Controllers\Voyager\VoyagerBaseController;
use App\Models\AccountSummary;
use App\Models\Credit;
use Illuminate\Support\Facades\Auth;
use App\Traits\Crypt;
use Illuminate\Http\Response;
use TCG\Voyager\Facades\Voyager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountSummaryController extends VoyagerBaseController
{
    // use Crypt;
    protected $model = AccountSummary::class;
    protected $controllerName = 'account-summary';

    public function index(Request $request)
    {
        $user = Auth::user();

        $config = [
            'title' => __('shm.page.' . str_replace('-', '_', $this->controllerName)),
            //'filter' => 'admin.account-detail.filter',
            'headers' => AccountSummary::getTranslatables(),
            'list_header' => $user->credit ? "admin.{$this->controllerName}.list-header" : null,
            'script' => "admin.{$this->controllerName}.script",
            'custom-mobile-view' => "admin.{$this->controllerName}.mobile",
            'rowNumber' => true,
            'actions' => ($user->building->show_expense_detail || $this->controllerName != 'expense') ? [
                'expand' => [
                    'title' => __('shm.action.expand'),
                    'js' => 'expandSummaryRow',
                    'icon' => 'voyager-double-down',
                    'permission' => 'view_account_summary',
                ],
            ] : [],
        ];

        $header = $this->getHeader();

        $slug = $this->getSlug($request);
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();
        $isServerSide = isset($dataType->server_side) && $dataType->server_side;
        $showCheckboxColumn = false;

        $list = AccountSummary::getList($user->building_id, $user->local_user_id);

        if ($request->wantsJson()) {
            return response()->json(compact('list'));
        }

        return view('admin.generic.list', compact(
            'user',
            'config',
            'list',
            'header',
            'slug',
            'dataType',
            'isServerSide',
            'showCheckboxColumn'
        ));
    }

    public function expand(Request $request)
    {
        $user = Auth::user();

        $data = AccountSummary::select('debt_category_name', 'cycle_name', 'debt_day', 'debt', 'paid', 'remain', 'create_date')
            ->where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->where('unit_id', $request->unit_id)
            ->where('block_id', $request->block_id)
            ->where('floor_id', $request->floor_id)
            ->where('debt_category_id', $request->debt_category_id)
            ->get()
            ->map(function ($row) {
                $row->create_date = $row->locale_create_date;
                $row->locale_debt = _N($row->debt);
                $row->locale_paid = _N($row->paid);
                $row->locale_remain = _N($row->remain);

                return $row;
            });

        return response()->json([
            'data' => $data
        ]);
    }

    protected function getHeader()
    {
        return [
            'debt_category_name' => __('shm.field.debt_category_name'),
            'cycle_name' => __('shm.field.cycle_name'),
            'debt_day' => __('shm.field.debt_day'),
            'locale_debt' => __('shm.field.debt'),
            'locale_paid' => __('shm.field.paid'),
            'locale_remain' => __('shm.field.remain'),
            'create_date' => __('shm.field.create_date'),
        ];
    }
}
