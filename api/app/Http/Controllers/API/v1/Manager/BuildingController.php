<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Traits\Message;
use TCG\Voyager\Models\User;

class BuildingController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxbuilding AS b')
            ->select(
                'us.xfull_name AS manager_name',
                'b.xbuilding_name AS building_name',
                'b.xbuilding_address AS building_address',
            )
            ->join('xxuser AS us', 'b.xbuilding_id', 'us.xbuilding_id')
            ->where('us.xuser_id', $user->id)
            ->where('b.xbuilding_id', $user->building_id)
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();
        
        DB::beginTransaction();
        try {
            DB::table('buildings')
                ->where('id', $user->building_id)
                ->update([
                    "name" => $request->building_name,
                    "address" => $request->building_address,
                ]);

            DB::table('users')
                ->where('id', $user->id)
                ->where('building_id', $user->building_id)
                ->update([
                    "name" => $request->manager_name,
                ]);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'ثبت اطلاعات واحد با مشکل مواجه شد',
            ], 500);        
        } 
            
        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات با موفقیت ثبت شد',
        ], 200);
    }

    ### send_otp
    public function send_otp(Request $request)
    {
        $user = authUser();
        // todo: change user otp for security

        $code = Cache::get(env('APP_NAME') . '_change_manager_otp_' . $request->mobile);
        $res = true;

        if (!$code) {
            $code = rand(10000, 99999);
            $res = Cache::set(env('APP_NAME') . '_change_manager_otp_' . $request->mobile, $code, env('APP_ENV') !== 'local' ? 120 : 30000);

        }
        $res = Message::sendOTP($request->mobile, $code);

        return response()->json([
            'status' => $res ? 'success' : 'error',
            'message' => $res ? 'کد با موفقیت ارسال شد' : 'ارسال کد با خطا مواجه شد',
        ], $res ? 200 : 500);
    }

    ### change_manager
    public function change_manager(Request $request)
    {
        $user = authUser();
        // todo: change user otp for security

        $code = Cache::get(env('APP_NAME') . '_change_manager_otp_' . $request->mobile);
        
        if (!$request->mobile || !$request->code || !$code || $request->code != $code) {
            return response()->json([
                'status' => 'error',
                'message' => 'کد اعتبارسنجی اشتباه است',
            ], 500);
        }

        DB::beginTransaction();

        try {

            $userRec = User::where('building_id', $user->building_id)
                ->where('id', $user->id)
                ->first();

            $userRec->name = $request->manager_name;
            $userRec->mobile = $request->mobile;
            $userRec->api_token = null;
            $userRec->save();

            Auth::logout();

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'جابجایی مدیر با موفقیت انجام شد.',
        ]);

    }
}
