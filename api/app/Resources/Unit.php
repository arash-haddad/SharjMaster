<?php

namespace App\Resources;

use App\Helpers\Resource;
use Illuminate\Support\Facades\DB;
use Arr;
use Str;

class Unit extends Resource
{

    public static function residentStatus(int $unitId, ?string $dateTable = null, ?string $startDate = null, ?string $endDate = null, ?string $type = 'current', ?int $debtorId = null)
    {
        // works for all types (current / civil / etc / bill)
        if (empty($dateTable)) {
            $dateTable = Cycle::createTempDate($startDate, $endDate);
        }
        $dateCount = [];
        $usedDate = [];
        $residentList = [];
        DB::table($dateTable . ' AS td')
            ->select('td.xdate', 'uu.xuser_id', 'uu.xuser_unit_id')
            ->leftJoin('xxuser_unit as uu', function ($qur) {
                $qur->whereRaw('td.xdate BETWEEN uu.xstart_date AND IFNULL(uu.xend_date, "2099-01-01")');
            })
            ->where('uu.xunit_id', $unitId)
            ->orderBy('td.xdate')
            ->orderBy('uu.xuser_unit_type_id', ($type == 'current' || $debtorId == 1) ? 'DESC' : 'ASC') // DESC => resident / ASC => owner
            ->get()
            ->each(function ($day) use (&$usedDate, &$residentList, &$dateCount) {
                if (isset($usedDate[$day->xdate])) {
                    return;
                }
                $userId = $day->xuser_id ?? -1;
                $dateCount[$userId] = ($dateCount[$userId] ?? 0) + 1;
                $usedDate[$day->xdate] = $userId;
                $residentList[$day->xuser_unit_id ?? -1][$day->xdate] = $userId;
            });

        return [
            'date_count' => $dateCount,
            'resident_list' => $residentList,
            'used_date' => $usedDate,
        ];
    }

    public static function allOk($buildingId)
    {
        $zeroCount = DB::table('xxunit AS u')
            ->select('u.xunit_id', 'u.xarea', 'u.xresident')
            ->where('u.xbuilding_id', $buildingId)
            ->where('xarea', 0)
            ->count();
        return $zeroCount == 0;
    }

    public static function subject(string $type, int $unitId, ?int $buildingId = null, ?string $date = null)
    {
        $unit = DB::table('xxuser_unit AS uu')
            ->where('uu.xunit_id', $unitId)
            ->when($buildingId, function ($qur, $buildingId) {
                $qur->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
                    ->where('u.xbuilding_id', $buildingId);
            })
            ->when(
                $date,
                function ($qur, $date) {
                    $date = date('Y-m-d', strtotime($date)); // reformat date
                    $qur->whereRaw($date . ' BETWEEN uu.xstart_date AND IFNULL(xend_date, "2099-01-01")');
                },
                function ($qur) {
                    $qur->where('uu.xuser_unit_status_id', 1);
                }
            )
            ->orderBy('uu.xuser_unit_type_id', $type == 'resident' ? 'DESC' : 'ASC')
            ->first();

        return $unit;
    }

    public static function resident(int $unitId, ?int $buildingId = null, ?string $date = null)
    {
        return self::subject('resident', $unitId, $buildingId, $date);
    }

    public static function owner(int $unitId, ?int $buildingId = null, ?string $date = null)
    {
        return self::subject('owner', $unitId, $buildingId, $date);
    }

    public static function inspect(string $type, array $timesheet): bool|\Exception
    {
        $type = Str::lower($type) == 'owner' ? 'owner' : 'resident';

        $deleteExists = collect($timesheet)->contains(fn ($item) => $item['deleted'] === true);

        $timesheet = Arr::where($timesheet, function ($item, $key) {
            return empty($item['deleted']);
        });
        
        // skip just delete in timesheet
        if ($deleteExists && empty($timesheet))
            return true;

        if (empty($timesheet)) {
            throw new \Exception('اطلاعات ناقص است.');
        }

        usort($timesheet, function ($a, $b) {
            return $a['start_date'] < $b['start_date'] ? 1 : -1;
        });

        foreach ($timesheet as $key => $item) {
            if ($item['start_date'] < '2000-01-01') {
                throw new \Exception('تاریخ ورود الزامی است.');
            }
            if (empty($item['end_date'])) {
                continue;
            }

            $diff = (int)date_diff(date_create($item['start_date']), date_create($item['end_date']))->format('%r%a');
            if ($diff < 1) {
                throw new \Exception('تاریخ ورود باید از تاریخ خروج کمتر باشد: ' . _D($item['end_date']));
            }
        }

        $pre = $timesheet[0];
        foreach ($timesheet as $key => $item) {
            if (!$key) {
                if (!empty($item['end_date']) && $type == 'owner') {
                    throw new \Exception('ملک با این تغییر فاقد مالک می‌شود. برای تغییر مالک جاری از کلید جابجایی در صفحه زیرین استفاده کنید.');
                }
                continue;
            }

            if ($item['start_date'] < '2000-01-01') {
                throw new \Exception('تاریخ ورود الزامی است.');
            }
            if ($item['end_date'] < '2000-01-01') {
                throw new \Exception('تاریخ خروج مالک / مستاجر قبلی الزامی است.');
            }

            $diff = (int)date_diff(date_create($item['end_date']), date_create($pre['start_date']))->format('%r%a');
            if ($diff < 1) {
                throw new \Exception('تاریخ ورود و خروج تداخل دارند: ' . _D($item['end_date']));
            } elseif ($diff != 1 && $type == 'owner') {
                throw new \Exception('تاریخ ورود و خروج مالکین نباید بیش از یک روز اختلاف داشته باشند: ' . _D($item['end_date']));
            }
            $pre = $item;
        }

        return true;
    }
}
