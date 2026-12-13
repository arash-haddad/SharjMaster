<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
#use App\Http\Controllers\Voyager\VoyagerBaseController;
use Illuminate\Support\Facades\Auth;
use App\Traits\Crypt;
use Illuminate\Http\Response;
use TCG\Voyager\Facades\Voyager;


class HomeController extends Controller
{
    // use Crypt;
    
    public function index()
    {
        $user = Auth::user();
        $response = new Response(view('layout.main'));
        if (empty($user)) {
            $response->withCookie(cookie('token', '0', -1))
            ->withCookie(cookie('active_building', '0', -1))
            ->withCookie(cookie('buildings', '0', -1))
            ->withCookie(cookie('config', '0', -1));
        }
        return $response;
    }

    public function demo()
    {
        if (Auth::loginUsingId(1000)) {
            return redirect('/admin');
        } else {
            abort(403, 'Unauthorized action.');
        }
    }

    // public function bill()
    // {
    //     // Check permission
    //     //$this->authorize('browse_account_summary');
        
    //     return Voyager::view('voyager::menus.browse', [
    //         'dataTypeContent' => [],
    //         'dataType' => [],
    //     ]);
    // }
}
