<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Resources\Building;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnitController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();
        $unitId = $request->unit_id;

        $complete = 0;
        $data = [];
        DB::table('xxunit AS u')
            ->select(
                'u.xunit_id',
                'u.xname',
                'uu.xuser_unit_type_id',
                'uu.xuser_unit_id',
                'us.xfull_name',
                'us.xuser_id',
                'us.xmobile',
                'f.xfloor_id',
                'f.xfloor_name',
                'u.xarea',
                'u.xresident',
            )
            ->join('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
            ->leftJoin('xxuser_unit AS uu', function ($q) {
                $q->on('u.xunit_id', 'uu.xunit_id');
                $q->where('uu.xuser_unit_status_id', 1);
            })
            ->leftJoin('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->where('u.xbuilding_id', $user->building_id)
            // ->whereRaw('CURDATE() BETWEEN xstart_date AND IFNULL(xend_date, "2099-01-01")')
            ->when($unitId, function ($q, $unitId) {
                $q->where('u.xunit_id', $unitId);
            })
            ->orderBy('f.xfloor_id')
            ->orderBy('u.xunit_id')
            ->orderBy('uu.xuser_unit_type_id', 'desc')
            ->get()
            ->each(function ($row) use (&$data, &$complete) {
                $data[ $row->xunit_id ]['icon'] = 'User';
                $data[ $row->xunit_id ]['color'] = rangiRangi($row->xunit_id);
                $data[ $row->xunit_id ]['unit_id'] = $row->xunit_id;
                $data[ $row->xunit_id ]['unit_name'] = $row->xname;
                $data[ $row->xunit_id ]['footage'] = $row->xarea ?: '';
                $data[ $row->xunit_id ]['resident_count'] = $row->xresident ?: '';
                $data[ $row->xunit_id ]['owner'] = $data[$row->xunit_id]['owner'] ?? [];
                $data[ $row->xunit_id ]['renter'] = $data[$row->xunit_id]['renter'] ?? [];
                if ($row->xuser_unit_type_id == 2) {
                    $data[ $row->xunit_id ]['renter'] = [
                        'user_unit_type_id' => $row->xuser_unit_type_id,
                        'debtor_id' => 1,
                        'user_unit_id' => $row->xuser_unit_id,
                        'user_id' => $row->xuser_id,
                        'name' => $row->xfull_name,
                        'mobile' => $row->xmobile,
                    ];
                } else {
                    if ($row->xuser_id) {
                        $complete++;
                    }
                    $data[ $row->xunit_id ]['owner'] = [
                        'user_unit_type_id' => $row->xuser_unit_type_id,
                        'debtor_id' => 2,
                        'user_unit_id' => $row->xuser_unit_id,
                        'user_id' => $row->xuser_id,
                        'name' => $row->xfull_name,
                        'mobile' => $row->xmobile,
                    ];
                }
                if (empty($data[ $row->xunit_id ]['resident'])) {
                    $data[ $row->xunit_id ]['resident'] = [
                        'user_unit_type_id' => $row->xuser_unit_type_id,
                        'debtor_id' => 1,
                        'user_unit_id' => $row->xuser_unit_id,
                        'user_id' => $row->xuser_id,
                        'name' => $row->xfull_name,
                        'mobile' => $row->xmobile,
                    ];
                    $data[ $row->xunit_id ]['floor'] = [
                        'floor_id' => $row->xfloor_id,
                        'floor_name' => $row->xfloor_name,
                    ];
                }
            });

        //$progressPercent = round($complete / count($data) * 100);
        $progress = Building::progress($user->building_id);

        return response()->json([
            'status' => 'success',
            'progress' => $progress,
            'list' => array_values($data),
        ]);
    }

    ### history
    public function history(Request $request)
    {
        $user = authUser();
        $unitId = $request->unit_id;

        $list = [];
        DB::table('xxuser_unit AS uu')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->where('u.xunit_id', $request->unit_id)
            // ->where('uu.xuser_unit_status_id', 2)
            ->orderBy('uu.xstart_date', 'DESC')
            ->get()
            ->each(function ($row) use (&$list) {
                $type = $row->xuser_unit_type_id == 1 ? 'owner_list' : 'renter_list';
                $list[$type][] = [
                    'user_unit_id' => $row->xuser_unit_id,
                    'user_id' => $row->xuser_id,
                    'name' => $row->xfull_name,
                    'start_date' => $row->xstart_date,
                    'locale_start_date' => _D($row->xstart_date, format: 'Y/m/d'),
                    'end_date' => $row->xend_date,
                    'locale_end_date' => _D($row->xend_date, format: 'Y/m/d'),
                ];
            });

        return response()->json([
            'status' => 'success',
            'list' => $list,
        ]);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();
        $unitList = $request->unit ?? [];
        $buildingId = $user->building_id;

        $res = false;
        DB::beginTransaction();

        foreach ($unitList as $unit) {
            $unit = (array)$unit;
            $payload = [];
            if ($unit['unit_name'] ?? false) {
                $payload['xname'] = $unit['unit_name'];
            }
            $payload['xarea'] = floatval($unit['footage'] ?? 0);
            $payload['xresident'] = intval($unit['resident_count'] ?? 1) ?: 1;

            DB::table('xxunit')
                ->where('xbuilding_id', $buildingId)
                ->where('xunit_id', $unit['unit_id'] ?? -1)
                ->update($payload);
            $res = true;
        }
        DB::commit();

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? '' : 'ثبت اطلاعات واحد با مشکل مواجه شد',
        ], $res ? 200 : 500);
    }

    ### store
    public function store_time(Request $request)
    {
        $user = authUser();
        $unitId = $request->unit_id;
        $timesheet = $user->timesheet ?? [];

        $res = rand(0, 1);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? 'ثبت اطلاعات با موفقیت انجام شد' : 'ثبت اطلاعات با مشکل مواجه شد',
        ], $res ? 200 : 500);
    }
}
