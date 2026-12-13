<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\User as UserModel;
use App\Resources\User as UserResource;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\MessageTrait;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // DEPRICATED
    public function sendOtp(Request $request)
    {
        if (empty($request->name)) {
            $user = $request->mobile ? UserModel::where('mobile', $request->mobile)
                ->first() : null;
            if (!$user || !$request->mobile) {
                $res = false;
                return response()->json([
                    'status' => 'error',
                    'message' => 'شماره شما در سامانه وجود ندارد',
                ], 500);
            }
        } else {
            // manager register
            $res = Cache::set(env('APP_NAME') . '_name_' . $request->mobile, $request->name, env('SESSION_LIFETIME', 300) * 60);
        }

        $code = rand(10000, 99999);
        $res = Cache::set(env('APP_NAME') . '_login_otp_' . $request->mobile, $code, env('APP_ENV') !== 'local' ? 300 : 30000);

        $res = MessageTrait::sendOTP($request->mobile, $code);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ارسال کد با خطا مواجه شد',
        ], $res ? 200 : 500);
    }


    public function login(Request $request)
    {
        if ($request->manager)
            return $this->loginManager($request);

        $user = $request->mobile ? UserModel::where('mobile', $request->mobile)
            ->where('role_id', 2)
            ->orderBy('last_login', 'DESC')
            ->first() : null;

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'شماره شما در سامانه وجود ندارد',
            ], 500);
        }

        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile);
        $code = preg_match('/^0900000/', $request->mobile) ? '00000' : ($code ?: rand(10000, 99999));
        Cache::set(env('APP_NAME') . '_login_otp_' . $request->mobile, $code, env('APP_ENV') !== 'local' ? 600 : 30000);

        $res = MessageTrait::sendOTP($request->mobile, $code);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ارسال کد با خطا مواجه شد',
            'privacy_signed' => !!($user->last_login ?? false),
        ], $res ? 200 : 500);
    }

    public function loginManager(Request $request)
    {
        if (!preg_match('/^09\d{9}$/', $request->mobile)) {
            return response()->json([
                'status' => 'error',
                'message' => 'فرمت تلفن همراه ارسال شده اشتباه است',
            ], 500);
        }

        $user = UserModel::where('mobile', $request->mobile)
            ->where('role_id', 3)
            ->orderBy('last_login', 'DESC')
            ->first();

        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile);
        $code = preg_match('/^0900000/', $request->mobile) ? '00000' : ($code ?: rand(10000, 99999));
        Cache::set(env('APP_NAME') . '_login_otp_' . $request->mobile, $code, env('APP_ENV') !== 'local' ? 600 : 30000);

        $res = MessageTrait::sendOTP($request->mobile, $code);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ارسال کد با خطا مواجه شد',
            'privacy_signed' => !!($user->last_login ?? false),
        ], $res ? 200 : 500);
    }

    public function register(Request $request)
    {
        $mobile = $request->mobile;
        if (!preg_match('/^09\d{9}$/', $mobile)) {
            return response()->json([
                'status' => 'error',
                'message' => 'فرمت تلفن همراه ارسال شده اشتباه است',
            ], 500);
        }

        $userExists = $mobile ? UserModel::where('mobile', $mobile)->exists() : false;

        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile);
        $code = preg_match('/^0900000/', $request->mobile) ? '00000' : ($code ?: rand(10000, 99999));
        Cache::set(env('APP_NAME') . '_login_otp_' . $mobile, $code, env('APP_ENV') !== 'local' ? 600 : 30000);

        $res = MessageTrait::sendOTP($mobile, $code);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ارسال کد با خطا مواجه شد',
            'user_exists' => $userExists,
        ], $res ? 200 : 500);
    }

    public function verify(Request $request)
    {
        if ($request->manager)
            return $this->verifyManager($request);

        $message = null;
        $buildingList = [];
        $selectedBuildingId = $request->building_id;

        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile);

        if (!$request->mobile || !$request->code || !$code || $request->code != $code) {
            return response()->json([
                'status' => 'error',
                'message' => 'کد اعتبارسنجی اشتباه است',
            ], 500);
        }

        // fetch users by the mobile number
        $user = UserModel::select('users.id', 'users.name AS full_name', 'users.building_id', 'buildings.name AS building_name', 'buildings.address', 'mobile')
            ->join('buildings', 'users.building_id', 'buildings.id')
            ->where('mobile', $request->mobile)
            ->where('users.role_id', 2)
            ->when($selectedBuildingId, function($q, $selectedBuildingId) {
                $q->where('buildings.id', $selectedBuildingId);
            })
            ->orderBy('buildings.created_at', 'DESC')
            ->get()
            ->each(function ($row) use (&$buildingList) {
                $buildingList[] = [
                    'building_id' => $row->building_id,
                    'name' => $row->building_name,
                    'address' => $row->address,
                ];
            });

        $buildingCount = count($buildingList);
        if (!$buildingCount) {
            return response()->json([
                'status' => 'error',
                'message' => 'ساختمان مورد نظر یافت نشد',
            ], 500);
        }

        // LOGIN
        // select building
        if ($buildingCount > 1) {
            return response()->json([
                'status' => 'ok',
                'comment' => "شما عضو {$buildingCount} ساختمان هستید. لطفا برای ادامه یکی را انتخاب کنید.",
                'redirect' => 'select-building',
                'mobile' => $request->mobile,
                'code' => $request->code,
                'building_list' => $buildingList,
            ], 200);
        }

        // clear otp token
        Cache::pull(env('APP_NAME') . '_login_otp_' . $request->mobile);
        $user = $user->first();
        Auth::login($user, $remember = true);
        // create token
        $user->api_token = Str::random(80);
        $user->last_login = Carbon::now();
        $user->save();

        return response()->json([
            'status' => 'ok',
            'message' => '',
            'token' => $user->api_token,
        ], 200);
    }

    public function verifyManager(Request $request)
    {
        $buildingList = [];
        $selectedBuildingId = $request->register ? null : $request->building_id;

        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile);

        if (!$request->mobile || !$request->code || !$code || $request->code != $code) {
            return response()->json([
                'status' => 'error',
                'message' => 'کد اعتبارسنجی اشتباه است',
            ], 500);
        }

        // fetch users by the mobile number
        $user = UserModel::select('users.id', 'users.name', 'users.building_id', 'buildings.name AS building_name', 'buildings.address', 'mobile')
            ->leftJoin('buildings', 'users.building_id', 'buildings.id')
            ->where('mobile', $request->mobile)
            ->where('users.role_id', 3)
            ->when($selectedBuildingId, function($q, $selectedBuildingId) {
                $q->where('buildings.id', $selectedBuildingId);
            })
            ->when($request->register, function ($q) {
                $q->whereNull('unit_count');
            }, function ($q) {
                $q->whereNotNull('unit_count');
            })
            ->orderBy('users.created_at', 'DESC')
            ->get()
            ->each(function ($row) use (&$buildingList) {
                if (!$row->building_id)
                    return;

                $buildingList[] = [
                    'building_id' => $row->building_id,
                    'name' => $row->building_name,
                    'address' => $row->address,
                ];
            });

        $firstUser = $user ? UserModel::find($user->first()->id ?? null) : null;
        $buildingCount = count($buildingList);

        // REGISTER new user
        if (!$buildingCount || $request->register) {
            $buildingList = [];
            $buildingCount = 0;

            $user = $firstUser ?? new UserModel();
            $user->email ??= $request->mobile . '#' . rand(10000, 99999);
            $user->mobile = $request->mobile;
            $user->role_id = 3;
            $user->api_token = Str::random(80);
            $user->last_login = Carbon::now();
            $user->save();

            return response()->json([
                'status' => 'ok',
                'message' => '',
                'redirect' => 'create-building',
                'register' => true,
                'token' => $user->api_token,
                'full_name' => $user->name,
                'building_name' => $firstUser->building_name ?? '',
                'building_address' => $firstUser->address ?? '',
                'building_list' => [],
                'new_building' => true,
            ], 200);
        }

        // LOGIN
        // select building
        if ($buildingCount > 1) {
            return response()->json([
                'status' => 'ok',
                'comment' => "شما مدیر {$buildingCount} ساختمان هستید. لطفا برای ادامه یکی را انتخاب کنید.",
                'redirect' => 'select-building',
                'mobile' => $request->mobile,
                'code' => $request->code,
                'building_list' => $buildingList,
            ], 200);
        }

        // clear otp token
        Cache::pull(env('APP_NAME') . '_login_otp_' . $request->mobile);
        Auth::login($firstUser, $remember = true);
        $firstUser->api_token = Str::random(80);
        $firstUser->last_login = Carbon::now();
        $firstUser->save();

        $status = UserResource::status($firstUser->id);

        return response()->json([
            'status' => 'ok',
            'message' => '',
            'redirect' => $status['state'],
            'token' => $firstUser->api_token,
        ], 200);
    }

    public function buildingList(Request $request)
    {
        $user = Cache::get(env('APP_NAME') . '_token_' . $request->bearerToken()) ?? authUser();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'اطلاعات کاربری شما منقضی شده. لطفا مجددا وارد شوید.',
            ], 500);
        }

        // fetch users by the mobile number
        $buildingList = UserModel::select('users.id', 'users.name AS full_name', 'users.building_id', 'buildings.name AS building_name', 'buildings.address', 'mobile')
            ->join('buildings', 'users.building_id', 'buildings.id')
            ->where('mobile', $user->mobile)
            ->where('users.role_id', $user->manager ? 3 : 2)
            ->orderBy('buildings.created_at', 'DESC')
            ->get()
            ->map(function($row) {
                return [
                    'building_id' => $row->building_id,
                    'name' => $row->building_name,
                    'address' => $row->address,
                ];
            });

        return response()->json([
            'status' => 'ok',
            'building_list' => $buildingList,
        ], 200);
    }

    public function selectBuilding(Request $request)
    {
        $code = Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile) ?? Cache::get(env('APP_NAME') . '_register_otp_' . $request->mobile);
        $res = ($request->code && $request->code == $code);

        if (!$res || !$request->mobile) {
            return response()->json([
                'status' => 'error',
                'message' => 'مهلت انتخاب شما منقضی شده. لطفا مجددا وارد شوید.',
            ], 500);
        }

        $user = UserModel::select('users.id', 'users.building_id', 'mobile')
            ->where('mobile', $request->mobile)
            ->where('users.building_id', $request->building_id)
            ->where('users.role_id', $request->manager ? 3 : 2)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'ساختمان مورد نظر یافت نشد!',
            ], 500);
        }

        // clear otp token
        Cache::pull(env('APP_NAME') . '_login_otp_' . $request->mobile);
        Auth::login($user, $remember = true);
        // create token
        $user->api_token = Str::random(80);
        $user->last_login = Carbon::now();
        $user->save();

        $status = UserResource::status($user->id);
        return response()->json([
            'status' => 'ok',
            'redirect' => $request->manager ? $status['state'] : null,
            'token' => $user->api_token,
        ], 200);

    }

    public function status(Request $request)
    {
        $user = UserModel::where('api_token', $request->bearerToken() ?: 'INVALID')
            ->first();
        if (empty($user)) {
            return response()->json([
                'status' => 'ok',
                'role' => null,
                'state' => null,
            ], 200);
        }

        $status = UserResource::status($user->id);

        return response()->json([
            'status' => 'ok',
            'role' => $status['role'],
            'state' => $status['state'],
        ], 200);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        UserModel::where('api_token', $request->bearerToken() ?: 'INVALID')
            ->update([
                'api_token' => null,
            ]);

        return response()->json([
            'status' => 'ok',
        ], 200);
    }

    public function demo(Request $request)
    {
        if (Auth::loginUsingId(1000)) {
            $token = '00000000000000000000000000000000000000000000000000000000000000000000000000000000';
            $user = UserModel::find(1000);
            Cache::set(env('APP_NAME') . '_token_' . $token, json_encode($user, JSON_UNESCAPED_UNICODE), env('SESSION_LIFETIME', 300) * 60);
            UserModel::where('id', 1000)->update([
                'name' => 'Demo',
                'real_email' => 'demo@sharjmaster.com',
                //'settings.locale' => 'fa',
                'api_token' => $token,
                'password' => '',
                'firebase_token' => null,
                'remember_token' => null,
            ]);
        } else {
            abort(403, 'Unauthorized action.');
        }

        return response()->json([
            'status' => 'ok',
            'message' => null,
            'redirect' => 'home',
            'token' => $token,
            'building_list' => [],
        ], 200);
    }
}
