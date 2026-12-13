<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Resources\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\CalendarUtils;

class UserUnitController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $data = DB::table('xxunit AS u')
            ->selectRaw('*')
            ->join('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->join('xxfloor AS f', 'u.xfloor_id', 'f.xfloor_id')
            ->get()
            ->each(function ($row) use (&$data) {
                $data[ $row->xunit_id ]['icon'] = 'User';
                $data[ $row->xunit_id ]['color'] = rangiRangi($row->xunit_id);
                $data[ $row->xunit_id ]['user_id'] = $row->xunit_id;
                $data[ $row->xunit_id ]['unit_name'] = $row->xname;
                if ($row->xuser_unit_type_id == 1) {
                    $data[ $row->xunit_id ]['owner'] = [
                        'debtor_id' => 2,
                        'user_unit_id' => $row->xuser_unit_id,
                        'name' => $row->xfull_name,
                    ];
                }
                if (empty($data[ $row->xunit_id ]['resident'])) {
                    $data[ $row->xunit_id ]['resident'] = [
                        'debtor_id' => 1,
                        'user_unit_id' => $row->xuser_unit_id,
                        'name' => $row->xfull_name,
                    ];
                    $data[ $row->xunit_id ]['floor'] = [
                        'floor_id' => $row->xfloor_id,
                        'floor_name' => $row->xfloor_name,
                    ];
                }
            });

        return response()->json([
            'status' => 'success',
            'list' => [
                [
                    'user_unit_id' => 21313,
                    'user_unit_type' => 'owner',
                    'user_unit_status' => 'current',
                    'start_date' => '2022-10-24',
                    'end_date' => null,
                    'user' => [
                        'user_id' => '1244',
                        'name' => 'علی علوی',
                    ],
                    'floor' => [
                        'floor_id' => '12',
                        'floor_name' => 'طبقه اول',
                    ],
                    'unit' => [
                        'unit_id' => '21',
                        'unit_name' => '101',
                    ],
                ],
                [
                    'user_unit_id' => 21313,
                    'user_unit_type' => 'renter',
                    'user_unit_status' => 'current',
                    'start_date' => '2022-10-24',
                    'end_date' => null,
                    'user' => [
                        'user_id' => '4231',
                        'name' => 'رضا مرتضوی',
                    ],
                    'floor' => [
                        'floor_id' => '12',
                        'floor_name' => 'طبقه اول',
                    ],
                    'unit' => [
                        'unit_id' => '23',
                        'unit_name' => '102',
                    ],
                ],
                [
                    'user_unit_id' => 21313,
                    'user_unit_type' => 'owner',
                    'user_unit_status' => 'current',
                    'start_date' => '2022-10-24',
                    'end_date' => null,
                    'user' => [
                        'user_id' => '3244',
                        'name' => 'محمد محمدی',
                    ],
                    'floor' => [
                        'floor_id' => '12',
                        'floor_name' => 'طبقه اول',
                    ],
                    'unit' => [
                        'unit_id' => '24',
                        'unit_name' => '103',
                    ],
                ],
                [
                    'user_unit_id' => 21313,
                    'user_unit_type' => 'owner',
                    'user_unit_status' => 'prior',
                    'start_date' => '2021-09-10',
                    'end_date' => '2022-09-10',
                    'user' => [
                        'user_id' => '3244',
                        'name' => 'محمد محمدی',
                    ],
                    'floor' => [
                        'floor_id' => '13',
                        'floor_name' => 'طبقه دوم',
                    ],
                    'unit' => [
                        'unit_id' => '25',
                        'unit_name' => '201',
                    ],
                ],
            ],
        ]);
    }

    ### store
    public function store(Request $request)
    {
        $user = authUser();

        $userId = $request->user_id;
        $name = $request->name;
        $mobile = $request->mobile;
        $unitId = $request->unit_id;
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $uuId = $request->user_unit_id;

        // create georgian dates
        $startDate = $startDate ? CalendarUtils::toGregorianDate(...explode('/', $startDate))->format('Y-m-d') : null;
        $endDate = $endDate ? CalendarUtils::toGregorianDate(...explode('/', $endDate))->format('Y-m-d') : null;

        DB::beginTransaction();

        try {

            if (empty($uuId) && $unitId) {
                // new renter
                $type = 'renter';

            } else {
                $userUnit = DB::table('xxuser_unit AS uu')
                    ->select('uu.xunit_id', 'uu.xuser_unit_id', 'uu.xuser_unit_type_id')
                    ->selectRaw('DATE(xstart_date) AS xstart_date, DATE(xend_date) AS xend_date')
                    ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
                    ->where('xuser_unit_id', $uuId)
                    ->where('u.xbuilding_id', $user->building_id)
                    ->when($unitId, function ($q, $unitId) {
                        $q->where('xunit_id', $unitId);
                    })
                    ->first();

                if (empty($userUnit)) {
                    throw new \Exception('ساکن قبلی یافت نشد!');
                }

                $type = $userUnit->xuser_unit_type_id == 2 ? 'renter' : 'owner';
            }

            if (empty($startDate) && $type == 'owner' && $endDate) {
                $startDate = date('Y-m-d', strtotime($endDate . ' +1 day'));
            }
            // before we validate dates we try to store the exit date
            // then check if start date is correct
            // if not, rollback everything and throw exception

            if ($uuId && empty($endDate)) {
                throw new \Exception('تاریخ خروج الزامی می‌باشند.');
            }
            if ($type == 'renter' && ($userId || $mobile) && empty($startDate)) {
                throw new \Exception('تاریخ ورود الزامی می‌باشند.');
            }
            if (empty($startDate) && empty($endDate)) {
                throw new \Exception('تاریخ ورود و خروج غلط می‌باشند.');
            }

            if ($uuId) {
                // remove xxuser_unit if start and end date for one user are the same
                if (($userUnit->xstart_date ?? -1) == $endDate) {
                    try {
                        DB::table('xxuser_unit')
                            ->where('xuser_unit_id', $userUnit->xuser_unit_id)
                            ->delete();
                        unset($uuId);
                    } catch (\Exception $e) {
                        throw new \Exception('به دلیل وجود اسناد مالی این رکورد قابل حذف نیست.');
                    }
                } elseif ($endDate) {
                    // normal progress
                    $payloadUU = [
                        'xuser_unit_status_id' => 2,
                        'xend_date' => $endDate,
                    ];
                    DB::table('xxuser_unit')
                        ->where('xuser_unit_id', $uuId)
                        ->update($payloadUU);
                }
            }
            // validate dates
            if ($type == 'renter') {
                // new renter with a gap with previous renter
                $invalidEndDate = false;
                if ($startDate) {
                    $invalidEndDate = DB::table('xxuser_unit AS uu')
                        ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
                        ->where('u.xunit_id', $unitId)
                        ->where('u.xbuilding_id', $user->building_id)
                        // ->where('uu.xuser_unit_status_id', 2)
                        ->where('uu.xuser_unit_type_id', 2)
                        ->where(function ($q) use ($startDate) {
                            $q->where('uu.xend_date', '>=', $startDate);
                            $q->orWhere('uu.xstart_date', '>=', $startDate);
                        })
                        ->value('xend_date');
                }

                if ($invalidEndDate) {
                    throw new \Exception('تاریخ ورود جدید و خروج قبلی تداخل دارند.');
                }
            }

            // insert user if not exists
            if (empty($userId) && $name) {
                $newUser = User::where('building_id', $user->building_id)
                    ->when($mobile, function ($q, $mobile) {
                        $q->where('mobile', $mobile);
                    }, function ($q) use ($name) {
                        $q->where(DB::raw('REPLACE(name, " ", "")'), str_replace(' ', '', $name));
                    })
                    ->first();

                if (empty($newUser)) {
                    $newUser = new User;
                    $newUser->id = User::randomId('users');
                    // create user
                    $newUser->role_id = 2; // customer
                    $newUser->password = '';
                    $newUser->mobile = $mobile;
                    $newUser->building_id = $user->building_id;
                    $newUser->local_user_id = $newUser->id;
                    $newUser->email = $newUser->id . '@' . $user->building_id;
                    $newUser->name = $name;
                    $newUser->type = 'حقیقی';
                    $newUser->admin = 0;
                    $newUser->creator = 0;
                    // save
                    $newUser->save();
                } else {
                    $newUser->name = $name;
                    $newUser->save();
                }

                $userId = $newUser->id;
            }

            if ($userId && $startDate) {
                // save user_unit
                $payload = [
                    'xuser_id' => $userId,
                    'xunit_id' => $unitId ?? $userUnit->xunit_id,
                    'xuser_unit_type_id' => $type == 'renter' ? 2 : 1,
                    'xuser_unit_status_id' => 1,
                    'xstart_date' => $startDate,
                ];
                DB::table('xxuser_unit')
                    ->insert($payload);
            }

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات ساکن با موفقیت به روز شد',
            'bulding_id' => $user->building_id,
            'userId' => $userId,
            'payload' => $payload ?? [],
            'payloadUU' => $payloadUU ?? [],
            'uuid' => $uuId ?? null,
        ]);
    }
    ### init (first init)
    public function init(Request $request)
    {
        $user = authUser();

        $userId = $request->user_id;
        $name = $request->name;
        $mobile = $request->mobile;
        $unitId = $request->unit_id;
        $uutId = $request->user_unit_type_id;
        $debt = $request->debt;

        //find duplicates
        $duplicate = DB::table('xxuser')
            ->where('xbuilding_id', $user->building_id)
            ->where('xuser_id', '<>', $userId)
            ->where('xmobile', $mobile ?: -1)
            ->count();

        if ($duplicate) {
            return response()->json([
                'status' => 'error',
                'message' => 'تلفن همراه وارد شده تکراری می‌باشد. در صورت نیاز این ساکن را حذف کرده سپس مجدد ثبت کنید.',
            ]);
        }

        User::where('building_id', $user->building_id)
            ->where('id', $userId)
            ->update([
                'name' => trim($name),
                'mobile' => trim($mobile),
            ]);

        $debtCategoryId = DB::table('xxdebt_category')
            ->where('xbuilding_id', $user->building_id)
            ->where('xdebt_category_code', 'first_document')
            ->value('xdebt_category_id');
        //todo: complete this <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<


        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات ساکن با موفقیت به روز شد',
        ]);
    }

    ### delete
    public function delete(Request $request)
    {
        $user = authUser();
        $uuId = (int)$request->user_unit_id;

        $res = false;
        if ($uuId) {
            $res = DB::statement('
                DELETE xxuser_unit_debt, xxuser_unit
                FROM xxuser_unit
                LEFT JOIN xxuser_unit_debt ON (xxuser_unit.xuser_unit_id = xxuser_unit_debt.xuser_unit_id)
                JOIN xxunit ON (xxunit.xunit_id = xxuser_unit.xunit_id)
                WHERE xxunit.xbuilding_id = ? AND xxuser_unit.xuser_unit_id = ?
            ', [$user->building_id, $uuId]);
        }

        return response()->json([
            'status' => $res ? 'success' : 'error',
            'message' => $res ? 'شخص از واحد حذف شد.' : 'عملیات حذف ناموفق بود',
            [$user->building_id, $uuId],
        ]);
    }

    ### store_time
    public function store_time(Request $request)
    {
        $user = authUser();
        $unitId = (int)$request->unit_id;
        $timesheet = $request->timesheet ?? [];
        // convert dates
        foreach ($timesheet as $key => $item) {
            $timesheet[$key]['start_date'] = !empty($item['start_date']) ? CalendarUtils::toGregorianDate(...explode('/', $item['start_date']))->format('Y-m-d') : null;
            $timesheet[$key]['end_date'] = !empty($item['end_date']) ? CalendarUtils::toGregorianDate(...explode('/', $item['end_date']))->format('Y-m-d') : null;
        }

        try {
            DB::beginTransaction();

            $uuIdList = [];
            foreach($timesheet as $key => $item) {
                $uuIdList[] = $item['user_unit_id'];
            }

            $uuIdList = DB::table('xxuser_unit AS uu')
                ->select('us.xfull_name', 'xuser_unit_id', 'xuser_unit_type_id')
                ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
                ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
                ->where('u.xbuilding_id', $user->building_id)
                ->where('u.xunit_id', $unitId)
                ->whereIn('uu.xuser_unit_id', $uuIdList)
                ->get();

            $type = $uuIdList->first()->xuser_unit_type_id == 1 ? 'owner' : 'renter';
            $uuList = $uuIdList->pluck('xfull_name', 'xuser_unit_id');
            $uuIdList = $uuIdList->pluck('xuser_unit_id');

            Unit::inspect($type, $timesheet);

            foreach($timesheet as $item) {
                if ($item['deleted'] ?? false) {
                    try {
                        DB::table('xxuser_unit AS uu')
                            ->where('uu.xuser_unit_id', $item['user_unit_id'])
                            ->whereIn('uu.xuser_unit_id', $uuIdList)
                            ->delete();
                    } catch (\Throwable $e) {
                        throw new \Exception("به دلیل وجود اسناد مالی برای {$uuList[$item['user_unit_id']]} امکان حذف وجود ندارد.");
                    }
                    continue;
                }
                // updates
                DB::table('xxuser_unit AS uu')
                    ->where('uu.xuser_unit_id', $item['user_unit_id'])
                    ->whereIn('uu.xuser_unit_id', $uuIdList)
                    ->update([
                        'xstart_date' => $item['start_date'],
                        'xend_date' => $item['end_date'] ?? null ?: null,
                        'xuser_unit_status_id' => ($item['end_date'] ?? null) == null ? 1 : 2,
                    ]);
            }

        } catch (\Exception $e) {

            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات با موفقیت ثبت شد.',
        ]);
    }
}
