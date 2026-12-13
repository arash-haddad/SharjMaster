<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Resources\Formula;
use App\Traits\MessageTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FormulaController extends Controller
{

    public function status(Request $request)
    {
        $user = authUser();
        $type = $request->type == 'civil' ? 'civil' : 'current';
        
        $formula = Formula::parse($type, $user->building_id);
        $status = Formula::status($user->building_id);
        // area exists in formula but empty area exists in units
        $footageText = 'ویرایش متراژ';
        if ($formula['area'] && $status['empty_area_count']) {
            $footageText = 'ثبت متراژ';
        }
        // resident exists in formula but empty resident exists in units
        $formulaText = 'ویرایش فرمول';
        if ($formula['empty']) {
            $formulaText = 'ثبت فرمول';
        }

        return response()->json([
            'status' => 'success',
            'formula' => $formula,
            'building_status' => $status,
            'debtor_list' => [
                [
                    'icon' => 'Add',
                    'color' => '#7468F0',
                    'text' => $formulaText,
                    'link' => "/formula?type={$type}&return=debt-registration/{$type}/store",
                ],
                [
                    'icon' => 'Add',
                    'color' => '#7468F0',
                    'text' => $footageText,
                    'link' => "/meterage?return=debt-registration/{$type}/store",
                ],
            ],
        ]);
    }

    ### get
    public function get(Request $request)
    {
        $user = authUser();
        $type = $request->type == 'civil' ? 'civil' : 'current';
        
        $formula = Formula::parse($type, $user->building_id);

        return response()->json([
            'status' => 'success',
            'list' => [
                'formula_exists' => !$formula['empty'],
                'fix' => $formula['fix'],
                'area' => $formula['area'],
                'residents' => $formula['residents'],
            ],
        ], 200);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();
        
        $type = $request->type == 'civil' ? 'civil' : 'current';
        $fix = abs($request->fix);
        $area = abs($request->area);
        $residents = abs($request->residents);

        if ($fix + $area + $residents == 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'لطفا مقادیر ورودی‌ها را تکمیل کنید',
            ], 400);
        }

        $debtCategory = DB::table('xxdebt_category AS dc')
            ->select('dc.*', 'xdebt_cat_unit_type_id')
            ->leftJoin('xxdebt_cat_unit_type AS dcut', 'dc.xdebt_category_id', 'dcut.xdebt_category_id')
            ->where('dc.xbuilding_id', $user->building_id)
            ->when($type == 'current', function ($qur) {
                $qur->where('xdebt_type', 1)
                    ->where('xdebtor_id', 1)
                    ->where('xcycle_id', 1);
            }, function ($qur) {
                $qur->where('xdebt_type', 1)
                    ->where('xdebtor_id', 2)
                    ->where('xcycle_id', 2);
            })
            ->first();
            
        $formula = [];
        if ($fix) {
            $formula[] = $fix;
        } 
        if ($area) {
            $formula[] = "[Area]*$area";
        }
        if ($residents) {
            $formula[] = "[Residents]*$residents";
        }
        $formula = implode('+', $formula);
        
        if ($debtCategory->xdebt_cat_unit_type_id ?? false) {
            DB::table('xxdebt_cat_unit_type')
                ->where('xdebt_cat_unit_type_id', $debtCategory->xdebt_cat_unit_type_id)
                ->update([
                    'xdebt_formula' => $formula,
                ]);
        } else {
            $utId = DB::table('xxunit_type')
                ->where('xbuilding_id', $user->building_id)
                ->value('xunit_type_id');

            DB::table('xxdebt_cat_unit_type')
                ->insert([
                    'xunit_type_id' => $utId,
                    'xdebt_formula' => $formula,
                    'xdebt_category_id' => $debtCategory->xdebt_category_id,
                ]);
        }

        MessageTrait::sendToAdmins("ثبت فرمول: " . $user->mobile . "\n\n{$formula}\n\n");

        return response()->json([
            'status' => 'success',
            'message' => 'فرمول با موفقیت ثبت شد',
        ], 200);
    }
}
