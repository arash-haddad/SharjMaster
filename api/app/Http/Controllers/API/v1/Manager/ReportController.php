<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class ReportController extends Controller
{
    ### bill
    public function bill()
    {
        // user_id
        // floor_id
        // from_unit
        // to_unit
        // debt_category_id
        // from_date
        // to_date
        $data = [];
        return response()->json([
            'status' => 'success',
            'link' => '//download.sharjmaster.com/pdf/'.__METHOD__.'_'.date('Ymd_His').'.pdf',
        ], 200);
    }

    ### managerial
    public function managerial(Request $request)
    {
        $data = [];
        return response()->json([
            'status' => 'success',
            'link' => '//download.sharjmaster.com/pdf/'.__METHOD__.'_'.date('Ymd_His').'.pdf',
        ], 200);
    }
}
