<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\DB as DBTrait;
use App\Traits\Crypt;
use App\Traits\Helper;
use Illuminate\Support\Facades\DB;
use Throwable;

class DocumentController extends Controller
{
    use Crypt, Helper, DBTrait;

    ### lite-first-document-get
    public function liteFirstDocumentGet(Request $request)
    {
        //todo: lite
        return response()->json([
            'status' => 'ok',
            'data' => [
            ],
            'message' => '',
        ]);
    }

    ### lite-first-document-store
    public function liteFirstDocumentStore(Request $request)
    {
        $user = authUser();

        $res = [];

        # update inital balance
        DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->update([
                'xinitial_balance' => $request->initial_balance,
            ]);
        
        foreach ($request->data ?? [] as $row) {
            $fdId = DB::table('xxfirst_document AS fd')
                ->join('xxunit AS u', 'u.xunit_id', 'fd.xunit_id')
                ->where('u.xbuilding_id', $user->building_id)
                ->where('fd.xunit_id', $row['unit_id'])
                ->where('fd.xuser_id', $row['user_id'])
                ->value('xfirst_document_id');
            // insert or update    
            if ($fdId) {
                DB::table('xxfirst_document')
                    ->where('xfirst_document_id', $fdId)
                    ->update([
                        'xdebt' => $row['debt'],
                    ]);
            } else {
                // security
                $dcId = DB::table('xxdebt_category AS dc')
                    ->join('xxunit AS u', 'dc.xbuilding_id', 'u.xbuilding_id')
                    ->join('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
                    ->where('u.xbuilding_id', $user->building_id)
                    ->where('u.xunit_id', $row['unit_id'])
                    ->where('uu.xuser_id', $row['user_id'])
                    ->where('xdebt_category_code', 'first_document')
                    ->value('xdebt_category_id');

                if ($dcId) {
                    DB::table('xxfirst_document')
                        ->insert([
                            'xunit_id' => $row['unit_id'],
                            'xuser_id' => $row['user_id'],
                            'xdebt' => $row['debt'],
                            'xuser_unit_status_id' => 1,
                            'xdebt_category_id' => $dcId,
                        ]);
                }
            }
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'سند افتتاحیه با موفقیت ثبت شد',
        ]);
    }

    ### lite-first-document-apply
    public function liteFirstDocumentApply(Request $request)
    {
        $user = authUser();

        // find units without owner
        $invalid = DB::table('xxunit AS u')
            ->select('f.xfloor_id', 'u.xunit_id', 'xfloor_name', 'u.xname')
            ->join('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
            ->leftJoin('xxuser_unit AS uu', function($q) {
                $q->on('u.xunit_id', 'uu.xunit_id')
                  ->where('xuser_unit_type_id', 1) 
                  ->where('xuser_unit_status_id', 1); 
            })
            ->where('u.xbuilding_id', $user->building_id)
            ->whereNull('uu.xuser_unit_id')
            ->get();
        
        if ($invalid) {
            return response()->json([
                'status' => 'error',
                'data' => $invalid,
                'message' => 'برای ' . count($invalid) . ' واحد مالک ثبت نشده',
            ], 500);
        }

        // set unit debt
        DB::transaction( function () use (&$res, $request, $user) {

            DB::table('xxunit AS u')
                ->select(['uu.xuser_unit_id', 'u.xunit_id', 'dc.xdebt_category_id', 'xdebt_category_name', 'fd.xdebt', 'uu.xstart_date'])
                ->join('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
                ->join('xxfirst_document AS fd', function($q) {
                    $q->on('u.xunit_id', 'fd.xunit_id')
                    ->on('uu.xuser_id', 'fd.xuser_id'); 
                })
                ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'fd.xdebt_category_id')
                ->leftJoin('xxuser_unit_debt AS uud', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
                ->where('u.xbuilding_id', $user->building_id)
                ->whereNull('xuser_unit_debt_id')
                ->get()
                ->each(function ($row) {
                    // xxunit_debt
                    $udId = DB::table('xxunit_debt')
                        ->insertGetId([
                            'xunit_id' => $row->xunit_id,
                            'xdebt_category_id' => $row->xdebt_category_id,
                            'xdebt_name' => $row->xdebt_category_name,
                            'xdebt' => $row->xdebt,
                            'xdebt_start' => $row->xstart_date,
                            'xdebt_end' => date('Y-m-d H:i:s'),
                        ]);
                    // xxuser_unit_debt
                    DB::table('xxuser_unit_debt')
                        ->insert([
                            'xuser_unit_id' => $row->xuser_unit_id,
                            'xunit_debt_id' => $udId,
                            'xdebt_day' => 1,
                            'xdebt_share' => $row->xdebt,
                        ]);
                    // todo: insert into xxasset xunit_debt_id xdebt_category_id string of xxunit_bedt 
                    // todo: insert into xxdebt  xunit_debt_id xdebt_category_id string of xxunit_bedt 
                });
        });

        $u = User::find($user->id);
        // ready for action
        $u->creator = 2;
        $u->save();

        return response()->json([
            'status' => 'ok',
            'message' => 'اسناد مالی با موفقیت ثبت شدند و آماده کار می‌باشند.',
        ]);

    }
}
