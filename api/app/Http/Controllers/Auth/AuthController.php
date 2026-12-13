<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\Message;
use Illuminate\Support\Facades\Cookie;
use Str;

######## DEPRECATED ###################

class AuthController extends Controller
{
    public function sendOtp(Request $request)
    {
        $user = $request->mobile ? User::where('mobile', $request->mobile)
            ->first() : null;
        if (!$user || !$request->mobile) {
            $res = false;
            return response()->json([
                'status' => 'error',
                'message' => 'شماره شما در سامانه وجود ندارد',
            ], 404);
        }
        $code = rand(10000, 99999);
        $res = Cache::set(env('APP_NAME') . '_login_otp_' . $request->mobile, $code, env('APP_ENV') !== 'local' ? 300 : 30000);

        $res = Message::sendOTP($request->mobile, $code);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ارسال کد با خطا مواجه شد',
        ], $res ? 200 : 500);
    }

    public function verify(Request $request)
    {
        $res = ($request->code && $request->code === Cache::get(env('APP_NAME') . '_login_otp_' . $request->mobile));
        if ($res && $request->mobile) {
            // fetch users by the mobile number
            $user = User::select('users.id', 'users.building_id', 'buildings.name', 'mobile')
                ->join('buildings', 'users.building_id', 'buildings.id')
                ->where('mobile', $request->mobile)
                ->when($request->building_id, function ($query, $building_id) {
                    $query->where('users.building_id', $building_id);
                })
                ->get();
            $userCount = $user->count();
            // clear otp
            if (env('APP_ENV') !== 'local' && $userCount <= 1) {
                Cache::pull(env('APP_NAME') . '_login_otp_' . $request->mobile);
            }

            if ($userCount > 1) {
                // multiple buildings with same mobile number
                $buildingList = $user->pluck('name', 'building_id')->toArray();
                session()->put('building', $buildingList);
            } elseif ($userCount == 1) {
                // return token
                $user = $user->first();
                Auth::login($user, $remember = true);
                // create token
                $token = Str::random(80);
                Cache::set(env('APP_NAME') . '_token_' . $token, json_encode($user, JSON_UNESCAPED_UNICODE), env('SESSION_LIFETIME', 300) * 60);
                $user->api_token = $token;
                $user->save();
            } elseif ($userCount == 0) {
                // no user found
                $res = false;
                $message = 'شماره شما در سامانه وجود ندارد';
            }
        } else {
            $message = 'کد اعتبارسنجی صحیح نمی‌باشد';
        }

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $message ?? null,
            'token' => $token ?? null,
            'building_list' => $buildingList ?? [],
        ], $res ? 200 : 500);
    }

    public function logout(Request $request)
    {
        Cookie::queue('token', '0', -1);
        $request->session()->flush();
        Auth::logout();
        return redirect(null, 302, [
            'Set-Cookie' => 'token=; expires=Wed, 17-Nov-2021 16:06:54 GMT; Max-Age=0; path=/'
        ])->route('home');
    }

    public function demo(Request $request)
    {
        if (Auth::loginUsingId(1000)) {
            $token = '00000000000000000000000000000000000000000000000000000000000000000000000000000000';
            $user = User::find(1000);
            Cache::set(env('APP_NAME') . '_token_' . $token, json_encode($user, JSON_UNESCAPED_UNICODE), env('SESSION_LIFETIME', 300) * 60);
            $user->update([
                'name' => 'Demo',
                'real_email' => 'demo@sharjmaster.com',
                'settings.locale' => 'fa',
                'token' => $token,
                'password' => '',
                'firebase_token' => null,
                'remember_token' => null,
            ]);
            $user->save();
        } else {
            abort(403, 'Unauthorized action.');
        }

        return response()->json([
            'status' => 'ok',
            'message' => null,
            'token' => $token,
            'building_list' => [],
        ], 200);
    }
}
