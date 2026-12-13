<?php

namespace App\Traits;

use Exception;
use Illuminate\Http\Request;

trait Crypt
{
    public function checkSign($request, Array $payload, $appendTime=true, $test=false)
    {
        $request = is_a($request, Request::class) ? $request : new Request((array)$request);

        if ($request->sign && $request->sign == env('STAGING_SIGN')) {
            return $request->sign;
        }
        if ($appendTime && (strtotime($request->time) < strtotime('-1 hour') || strtotime($request->time) > strtotime('+1 hour'))) {
            //todo: activate this line
            throw new Exception('Time is out of range', 420);
        }

        $sign = '';
        foreach ($payload as $key) {
            $sign .= $request->$key;
            $ttt[$key] = $request->$key;
        }
        //return [$ttt, $appendTime, $sign, $sign . ($appendTime ? $request->time : '') . env('APP_PKEY'), sha1($sign . ($appendTime ? $request->time : '') . env('APP_PKEY'))];
        $sign = sha1($sign . ($appendTime ? $request->time : '') . env('APP_PKEY'));

        if ($test) die($sign);

        if ($sign != $request->sign) {
            throw new Exception('Sign is not valid', 400);
        }

        return $sign;
    }

    public function uuid()
    {
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
    }

    public function licenseKey($building)
    {
        return strtr(trim(base64_encode(hash('sha512', $building->id . '-' . $building->token . '/' . env('APP_PKEY'), true)), '='), '+/', '._');
    }
}
