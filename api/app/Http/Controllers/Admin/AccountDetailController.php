<?php

namespace App\Http\Controllers\Admin;

#use App\Http\Controllers\Controller;
use App\Http\Controllers\Voyager\VoyagerBaseController;
use App\Models\AccountDetail;
use Illuminate\Support\Facades\Auth;
use App\Traits\Crypt;
use Illuminate\Http\Response;
use TCG\Voyager\Facades\Voyager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountDetailController extends VoyagerBaseController
{
    // use Crypt;
    protected $model = AccountDetail::class;

    public function index(Request $request)
    {
        $user = Auth::user();

        $config = [
            'title' => __('shm.page.account_detail'),
            'filter' => 'admin.account-detail.filter',
            'headers' => $this->model::getTranslatables(),
            'custom-mobile-view' => 'admin.account-detail.mobile',
            'rowNumber' => true,
        ];

        $slug = $this->getSlug($request);
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();
        $isServerSide = isset($dataType->server_side) && $dataType->server_side;
        $showCheckboxColumn = false;

        $list = $this->model::where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->when($request->startDate, function ($query, $startDate) {
                return $query->where('create_date', '>=', $startDate);
            })
            ->when($request->endDate, function ($query, $endDate) {
                return $query->where('create_date', '<=', $endDate . ' 23:59:59');
            })
            ->get()
            ->map(function ($row) {
                $res = $row;//->toArray();
                foreach ($row->getMutatedAttributes() as $mutator) {
                    $res->$mutator = $row->$mutator;
                }
                $row->locale_debtor = _N($row->debtor);
                $row->locale_creditor = _N($row->creditor);
                $row->locale_balance = _N($row->balance);
                return $res;
            });
        // dd($list);
        if ($request->startDate) {
            $remain = $this->model::where('building_id', $user->building_id)
                ->select(DB::raw('SUM(creditor - debtor) as remain'))
                ->where('user_id', $user->local_user_id)
                ->where('create_date', '<', $request->startDate)
                ->first();

            $remain = $remain ? $remain->remain : 0;
            $list = collect([(object)[
                'unit_name' => 'remain',
                'block_name' => '',
                'floor_name' => '',
                'debt_category_name' => '',
                'cycle_name' => '',
                'debtor' => $remain < 0 ? abs($remain) : 0,
                'creditor' => $remain > 0 ? $remain : 0,
                'balance' => $remain,
                'create_date ' => '',
            ]])->concat($list);
        }
        //dd($list);

        if ($request->wantsJson()) {
            return response()->json(compact('list'));
        }

        return view('admin.generic.list', compact(
            'config',
            'list',
            'slug',
            'dataType',
            'isServerSide',
            'showCheckboxColumn'
        ));
    }
}
