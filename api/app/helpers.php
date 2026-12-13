<?php

use Hamcrest\Type\IsString;

function _D($date, $format = null, $locale = null)
{
    if (empty($date) || substr($date, 0, 10) == '0000-00-00') {
        return null;
    }

    if (empty($locale)) {
        $locale = app()->currentLocale() ?? 'fa';
    }

    if (gettype($date) == 'string') {
        $date = strtotime($date);
    }
    
    if (in_array($locale, ['en'])) {
        return date($format ?? 'F j, Y', $date);
    } elseif (in_array($locale, ['es', 'tr'])) {
        return date($format ?? 'd F Y', $date);
    } elseif ($locale == 'fa') {
        return \Morilog\Jalali\CalendarUtils::strftime($format ?? 'j F Y', $date);
    } else {
        return date($format ?? 'Y/m/d', $date);
    }
}

function _N($n, $locale = null)
{
    $decimal = authUser()->building->currency_decimal ?? 0;
    $n = (float)preg_replace('/٬|,|٫|٬|/u', '', $n);
    if (empty($locale)) {
        $locale = app()->currentLocale() ?? 'fa';
    }
    
    if (in_array($locale, ['es', 'tr'])) {
        return number_format($n, $decimal, ',', '.');
    } elseif ($locale == 'fa') {
        return number_format($n, $decimal, '٫', '٬');
    } else {
        return number_format($n, $decimal, '.', ',');
    }
}
function _C($n, $locale = null, $forcePlus = false)
{
    if (empty($n)) {
        return $n;
    }
    if (empty($locale)) {
        $locale = app()->currentLocale() ?? 'fa';
    }

    $n = _N($n, $locale);
    if ($locale == 'fa') {
        if (strpos($n, '-') === 0) {
            $n = str_replace('-', '', $n) . '-';
        } elseif ($forcePlus) {
            $n = $n . '+';
        }
    }

    return $n . currency();
}

function _R($n)
{
    return round($n, authUser()->building->currency_decimal ?? 0);
}

function filter(array $ar, array $keyList)
{
    $res = [];
    foreach ($keyList as $key) {
        $res[$key] = $ar[$key] ?? null;
    }
    return $res;
}

function rangiRangi($id)
{
    $list = ['#7367F0', '#FF9F43', '#28C76F', '#7367F0'];
    $idx = crc32($id . 'rangiRangi') % count($list);
    return $list[$idx];
}

function cycleName($gDate)
{
    if (empty($gDate)) return null;
    
    if (gettype($gDate) == "string") {
        $gDate = strtotime($gDate);
    }
    return \Morilog\Jalali\CalendarUtils::strftime("F-Y", $gDate);
}

function isMobile($mobile): bool
{
    return preg_match('/^09\d{9}$/', $mobile);
}

function authUser($user = null)
{
    if ($user) {
        request()->attributes->set('auth_user', $user);
    } else {
        $user = request()->attributes->get('auth_user');
    }
    return $user;
}

function currency($translate = true)
{
    $map = [
        'IRR' => "\xC2\xA0﷼",
        'IRT' => "\xC2\xA0تومان",
        'CAD' => '$',
        'USD' => '$',
        'YTL' => '₺',
        'EUR' => '€',
    ];

    $currency = authUser()->building->currency ?? 'IRR';
    return $translate ? strtr($currency, $map) : $currency;
}