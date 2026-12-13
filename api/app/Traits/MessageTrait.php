<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use App\Helpers\Kavenegar;
use Kutia\Larafirebase\Facades\Larafirebase;

trait MessageTrait
{

    public static function send($userId, $text)
    {

    }

    public static function sendTelegramMessage($chatId, $text)
    {
        try {
            $chatId = intval($chatId);
            $text = urlencode($text);
            $url = sprintf(env('TELEGRAM_URL'), $chatId, $text);
            usleep(10000);
            $cmd = "curl '{$url}' -sqL > /dev/null 2>&1 &";
            shell_exec($cmd);
            // $res = Http::get(env('TELEGRAM_URL'), [
            //         "id" => (int)$chatId,
            //         "text" => (string)$text,
            // ]);
        } catch (\Throwable $e) {
            \Log::info($e->getMessage());
            return null;
        }
        return [];
    }

    public static function sendSMS($mobile, $text)
    {
        // self::sendToAdmins($text);
        // $kaveNegar = new Kavenegar(env('KAVEHNEGAR_API_KEY'));
        // return $kaveNegar->Send($mobile, $text);
    }

    public static function sendOTP($mobile, $code)
    {
        self::sendToAdmins("OTP => {$code}\n\nMobile: 0" . ltrim($mobile, '0'));
        if ($mobile && !preg_match('/^0900000/', $mobile) /* && env('APP_ENV') === 'production' */) {
            $kaveNegar = new Kavenegar(env('KAVEHNEGAR_API_KEY'));
            try {
                $kaveNegar->sendOTP($mobile, $code);
            } catch (\Throwable $e) {
                // todo: change this to false
                return false;
            }
        }
        return true;
    }

    // ------------------------------- custom messages
    public static function debug()
    {
        return self::sendTelegramMessage(65013912, json_encode(func_get_args(),
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_PRETTY_PRINT
        ));
    }

    public static function sendToAdmins($msg)
    {
        $res = [];
        collect(preg_split('/[^\d]+/', env('TELEGRAM_CHAT_IDS', 65013912), -1, PREG_SPLIT_NO_EMPTY))->map(function ($chatId) use ($msg, &$res) {
            $res[] = self::sendTelegramMessage($chatId, $msg);
        });
        return $res;
    }

    // send firebase notification to users
    public function sendNotification($tokenList, $title, $body, $data = [])
    {
        // foreach ($tokenList ?? [] as $token) {
        //     $token = request()->cookie('firebase_token');
        //     if ($token) {
        //         $res = Http::post(env('FIREBASE_URL'), [
        //             'to' => $token,
        //             'notification' => [
        //                 'title' => $title,
        //                 'body' => $body,
        //                 'text' => $body,
        //                 "click_action" => "admin/building/" . $data['building_id'],
        //             ],
        //             'data' => $data,
        //         ]);
        //         $result[$token] = json_decode($res->body());
        //     }
        // }
        $result = Larafirebase::withTitle($title)
            ->withBody($body)
            ->withClickAction("admin/building/" . $data['building_id'])
            //->withData($data)
            // ->withImage('https://firebase.google.com/images/social.png')
            // ->withIcon('https://seeklogo.com/images/F/firebase-logo-402F407EE0-seeklogo.com.png')
            ->sendNotification($tokenList);

        return $result ?? false;
    }

}
