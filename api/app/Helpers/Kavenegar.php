<?php

namespace App\Helpers;

use App\Traits\Message;
use Illuminate\Support\Facades\Http;

class Kavenegar
{
    use Message;
    private $API_KEY ;
    function __construct($api_key) {
        $this->API_KEY = $api_key;

    }
    function sendOTP($mobile, $token)
    {
        $response = Http::asForm()->post("https://api.kavenegar.com/v1/$this->API_KEY/verify/lookup.json", [
            'receptor' => $mobile,
            'token' => $token,
            'template' => 'charge-otp',
        ])->throw(function ($response, $e) use ($mobile, $token) {
            static::debug([
                'file' => __FILE__ . ':' . __LINE__,
                'mobile' => $mobile,
                'token' => $token,
                'response' => $response,
                'exception' => $e->getMessage(),
            ]);
            return $response->json();
        });

        if ($response->successful()){
            $res_data =  $response->json();

            if (isset($res_data['return'] ) and isset($res_data['return']['status']) and $res_data['return']['status'] == 200){
               return true;
            }
            return false;
        }

        return false;
    }
}
