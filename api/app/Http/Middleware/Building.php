<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Building
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $buildingList = $request->session()->get('building');
        // if (count($buildingList) > 1) {
        //     //dd($buildingList);
        //     dd(get_class_methods(response()));
        //     response()->setcookie('building', json_encode($buildingList), 0);
        // }
        //dd($buildingList);
        return $next($request);
    }
}
