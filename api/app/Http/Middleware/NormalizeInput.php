<?php

namespace App\Http\Middleware;

use Closure;

class NormalizeInput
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
        $request->merge(self::normalize($request->all()));
        
        return $next($request);
    }

    protected static function normalize($inp)
    {
        if (is_iterable($inp)) {
            foreach ($inp as $key => $val) {
                $inp[$key] = self::normalize($val);
            }
        } elseif (is_string($inp)) {
            $inp = self::fa2enDigit($inp);
            if (preg_match('/^\d{1,3}([,٬٫،]\d{3})+$/', $inp)) {
                $inp = preg_replace('/[^\d]+/', '', $inp);
            }
        }
        return $inp;
    }

    protected static function fa2enDigit($txt)
    {
        $trans = [
            "۰"=>"0","۱"=>"1","۲"=>"2","۳"=>"3","۴"=>"4","۵"=>"5","۶"=>"6","۷"=>"7","۸"=>"8","۹"=>"9",
            "٠"=>"0","١"=>"1","٢"=>"2","٣"=>"3","٤"=>"4","٥"=>"5","٦"=>"6","٧"=>"7","٨"=>"8","٩"=>"9",
        ];
        return strtr($txt, $trans);  
    }
}