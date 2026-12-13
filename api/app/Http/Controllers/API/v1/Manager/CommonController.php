<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Models\VideoLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class CommonController extends Controller
{
    ### time
    public function time()
    {
        return response()->json([
            'timestamp' => date('Y-m-d H:i:s'),
            'iso_date' => date('c'),
            'locale_date' => _D(date('Y-m-d'), format: "Y/m/d"),
            'locale_month' => _D(date('Y-m-d'), format: "F"),
        ]);
    }

    ### cycle_detail
    public function cycle_detail(Request $request)
    {
        // DB::statement('TRUNCATE TABLE xxcycle_detail');

        // for ($y = 1400; $y < 1500; $y++) {
        //     for ($m = 1; $m < 13; $m ++) {
        //         $d = CalendarUtils::jalaliMonthLength($y, $m);
        //         $start = CalendarUtils::createCarbonFromFormat('Y/n/j', "$y/$m/1");
        //         $end = CalendarUtils::createCarbonFromFormat('Y/n/j', "$y/$m/$d");
        //         $mName = CalendarUtils::date("F", $start);
        //         DB::table('xxcycle_detail')
        //             ->insert([
        //                 'xcycle_id' => 1,
        //                 'xyear' => $y,
        //                 'xcycle_name' => $mName . '-' . $y,
        //                 'xcycle_start' => $start,
        //                 'xcycle_end' => $end,
        //             ]);
        //     }
        // }

        $y = CalendarUtils::date("Y");
        $data = DB::table('xxcycle_detail')
            ->selectRaw('xcycle_detail_id AS cycle_detail_id, xcycle_name AS cycle_name, IF(NOW() BETWEEN xcycle_start AND xcycle_end, 1, 0) AS is_current')
            ->where('xyear', $y)
            ->orWhereRaw('xcycle_start BETWEEN NOW() - INTERVAL 5 MONTH AND NOW() + INTERVAL 3 MONTH')
            ->orderBy('xcycle_detail_id', 'DESC')
            ->get()
            ->map(function ($row) {
                $cycleName = explode('-', $row->cycle_name);
                $row->cycle_name = "$cycleName[1] - $cycleName[0]";
                return $row;
            });

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ], 200);
    }

    ### split_type
    public function split_type(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'list' => [
                0 => [
                    'split_type_id' => 2,
                    'split_type' => 'بصورت مساوی بین واحدها',
                    'split_type_info' => 'در این حالت مبلغ قبض یا هزینه به صورت مساوی بین کلیه ساکنین تقسیم می‌شود.',
                ],
                1 => [
                    'split_type_id' => 3,
                    'split_type' => 'بر اساس متراژ واحد',
                    'split_type_info' => 'در این حالت مبلغ قبض یا هزینه با توجه به میزان متراژ واحد، بین ساکنین تقسیم می‌شود.',
                ],
                2 => [
                    'split_type_id' => 4,
                    'split_type' => 'بر اساس تعداد افراد',
                    'split_type_info' => 'در این حالت مبلغ قبض یا هزینه با توجه به تعداد ساکنین هر واحد، بین ساکنین تقسیم می‌شود.',
                ],
            ],
        ], 200);
    }

    ### debt_category
    public function debt_category(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxdebt_category')
            ->select('xdebt_category_id AS debt_category_id', 'xdebt_category_name AS debt_category_name')
            ->where('xdebt_type', 1)
            ->where('xbuilding_id', $user->building_id)
            ->orderBy('xdebt_category_id')
            ->get();

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ], 200);
    }

    ### receipt_type
    public function receipt_type(Request $request)
    {
        $data = DB::table('xxreceipt_type')
            ->where('xreserved', 0)
            ->pluck('xreceipt_type', 'xreceipt_type_id');

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ], 200);
    }

    ### bill
    public function bill(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxdebt_category')
            ->where('xbuilding_id', $user->building_id)
            ->where('xdebt_type', 5)
            ->pluck('xdebt_category_name', 'xdebt_category_id');

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ], 200);
    }

    ### floor
    public function floor(Request $request)
    {
        $user = authUser();

        $list = [];
        DB::table('xxfloor AS f')
            ->join('xxunit AS u', 'f.xfloor_id', 'u.xfloor_id')
            ->where('f.xbuilding_id', $user->building_id)
            ->orderBy('f.xfloor_id')
            ->orderBy('u.xunit_id')
            ->get()
            ->map(function ($row) use(&$list) {
                $key = $row->xfloor_id;

                if (empty($list[$key])) {
                    $list[$key] = [
                        'floor_id' => $row->xfloor_id,
                        'floor_name' => $row->xfloor_name,
                        'unit_list' => [],
                    ];
                }
                $list[$key]['unit_list'][] = [
                    'unit_id' => $row->xunit_id,
                    'unit_name' => $row->xname,
                ];
            });

        return response()->json([
            'status' => 'success',
            'list' => array_values($list),
        ], 200);
    }

    ### videoLog
    public function videoLog(Request $request)
    {
        $user = authUser();

        VideoLog::insert([
            'user_id' => $user->id,
            'video_index' => $request->idx,
            'user_agent' => $request->userAgent(),
            'app' => $request->header('X-Application'),
            'version' => $request->header('X-Version'),
            'created_at' => Carbon::now(),
        ]);

        return response()->json([
            'status' => 'success',
        ], 200);
    }

    ###
}
