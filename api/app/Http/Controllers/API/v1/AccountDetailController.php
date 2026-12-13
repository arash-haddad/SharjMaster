<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AccountDetailController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $list = AccountDetail::where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->when($request->startDate, function ($query, $startDate) {
                return $query->where('create_date', '>=', $startDate);
            })
            ->when($request->endDate, function ($query, $endDate) {
                return $query->where('create_date', '<=', $endDate . ' 23:59:59');
            })
            ->orderBy('create_date', 'DESC')
            ->orderBy('debt_start', 'DESC')
            ->orderBy('block_id' )
            ->orderBy('floor_id' )
            ->orderBy('unit_id' )
            ->orderBY('dispatch_id', 'DESC')
            ->get()
            ->map(function ($row) {
                $res = $row;//->toArray();
                foreach ($row->getMutatedAttributes() as $mutator) {
                    $res->$mutator = $row->$mutator;
                }
                // if (empty($row->debt_category_name)) {
                //     $row->debt_category_name = $row->unit_name;
                //     $row->unit_name = null;
                // } 
                // return $row;
                return [
                    'income_id' => $row->dispatch_id,
                    'debtor' => _R($row->debtor),
                    'locale_debtor' => _C(-1 * $row->debtor),
                    'creditor' => _R($row->creditor),
                    'locale_creditor' => _C($row->creditor, forcePlus: true),
                    'balance' => _R($row->balance),
                    'locale_balance' => _C($row->balance),
                    'full_name' => $row->full_name,
                    'receipt' => $row->unit_name,
                    'unit_name' => $row->unit_name,
                    'block_name' => $row->block_name,
                    'floor_name' => $row->floor_name,
                    'debt_category_name' => $row->debt_category_name,
                    'cycle_name' => $row->cycle_name,
                    'debt_start' => $row->debt_start,
                    'debt_end' => $row->debt_end,
                    'create_date' => $row->create_date,
                    'comment' => $row->comment,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                    'locale_debt_start' => $row->locale_debt_start,
                    'locale_debt_end' => $row->locale_debt_end,
                    'locale_create_date' => $row->locale_create_date,
                    'locale_fee_date' => $row->cycle_name,
                ];
            });
        
        if ($request->startDate) {
            $remain = AccountDetail::where('building_id', $user->building_id)
                ->selectRaw('SUM(creditor - debtor) as remain')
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
                'debtor' => _R($remain < 0 ? abs($remain) : 0),
                'creditor' => _R($remain > 0 ? $remain : 0),
                'balance' => _R($remain),
                'create_date ' => '',
            ]])->concat($list);
        }
        
        $header = [
            'unit_name' => __('shm.field.unit_name'),
            'block_name' => __('shm.field.block_name'),
            'floor_name' => __('shm.field.floor_name'),
            'debt_category_name' => __('shm.field.debt_category_name'),
            'cycle_name' => __('shm.field.cycle_name'),
            'locale_debtor' => __('shm.field.debtor'),
            'locale_creditor' => __('shm.field.creditor'),
            'locale_balance' => __('shm.field.balance'),
            'locale_create_date' => __('shm.field.create_date'),
        ];
        return response()->json([
            'status' => 'success',
            'header' => $header,
            'building_name' => $user->building->name,
            'list' => $list->toArray(),
        ]);
    }
}
