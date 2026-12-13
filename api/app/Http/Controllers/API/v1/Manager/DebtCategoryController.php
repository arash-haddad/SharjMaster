<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Helpers\Math;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class DebtCategoryController extends Controller
{
    use Math;

    ### index
    public function index(Request $request)
    {
        $user = authUser();
        $type = $request->debt_type ?? [5];
        
        $list = DB::table('xxdebt_category AS dc')
            ->where('dc.xbuilding_id', $user->building_id)
            ->whereIn('dc.xdebt_type', (array)$type)
            ->orderBy('dc.xdebt_type', 'DESC')
            ->orderBy('dc.xdebt_category_id')
            ->get()
            ->map(function ($row) {
                return [
                    'debt_category_id' => $row->xdebt_category_id,
                    'debt_category_name' => $row->xdebt_category_name,
                    'debtor_id' => $row->xdebtor_id,
                    'debt_type' => $row->xdebt_type,
                ];
            });

        return response()->json([
            'status' => 'success',
            'debtor_list' => [
                'list' => $list,
            ],
        ]);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();

        //todo: complete
        $debtCategoryId = $request->debt_category_id;
        $debtCategoryName = $request->debt_category_name;
        $debtorId = $request->debtor_id;

        $payload = [
            'xbuilding_id' => $user->building_id,
            'xdebt_type' => 5,
            'xdebt_category_name' => $debtCategoryName,
            'xdebtor_id' => $debtorId,
        ];

        if ($debtCategoryId) {
            DB::table('xxdebt_category')
                ->where('xbuilding_id', $user->building_id)
                ->where('xdebt_category_id', $debtCategoryId)
                ->update($payload);
        } else {
            $debtCategoryId = DB::table('xxdebt_category')
                ->insertGetId($payload);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'عنوان قبض با موفقیت ثبت شد',
        ]);
    }

    ### delete
    public function delete(Request $request)
    {
        $user = authUser();
        $dcId = intval($request->debt_category_id) ?: null;

        $res = false;
        if ($dcId) {
            try {
                $res = DB::table('xxdebt_category')
                    ->where('xbuilding_id', $user->building_id)
                    ->where('xdebt_category_id', $dcId)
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
