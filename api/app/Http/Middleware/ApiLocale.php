<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class ApiLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = authUser() ?? auth('api')->user();

        if ($user) {
            authUser($user);
            app()->setLocale($user->settings['locale'] ?? $user->building->locale ?? 'fa');
        }
        
        return $next($request);
    }
}