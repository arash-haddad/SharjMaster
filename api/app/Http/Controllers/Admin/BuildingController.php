<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
#use App\Http\Controllers\Voyager\VoyagerBaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Str;

class BuildingController extends Controller
{
   
    public function index(Request $request, int $id)
    {
        $user = Auth::user();

        $newUser = User::query()
            ->where('mobile', $user->mobile)
            ->where('building_id', $id)
            ->first();
        // use not found exception
        if (!$newUser) {
            return redirect()->back()->with('error', 'شماره تلفن شما در سامانه وجود ندارد');
        }

        Auth::login($newUser, $remember = true);
        // generate new token
        $token = Str::random(255);
        Redis::set(env('APP_NAME') . '_token_' . $token, json_encode($user, JSON_UNESCAPED_UNICODE),
            'EX', env('SESSION_LIFETIME', 300) * 60);
        return redirect($request->next ?? route('voyager.dashboard'), 302, [])
            ->withCookie(cookie('token', $token, env('SESSION_LIFETIME', 300) * 60));
    }
}
