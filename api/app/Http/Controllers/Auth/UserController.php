<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function setToken(Request $request)
    {
        User::query()
            ->where('mobile', Auth::user()->mobile)
            ->get()
            ->map(function ($user) use ($request) {
                $tokens = $user->firebase_token;
                $tokens[] = $request->token;
                $user->firebase_token = array_unique($tokens);
                $user->save();
            });
        return response()->json(['status' => 'success']);
    }

    ### get config
    function getConfig(Request $request)
    {
        $user = Auth::user();

        $config = [
            'building_list' => $request->session()->get('building'),
            'show_expense' => $user->building->show_expense,
            'show_expense_detail' => $user->building->show_expense_detail,
            'show_charts' => $user->building->show_charts,
        ];

        return response()->json($config, 200);
    }
}
