<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Message;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Traits\Crypt;
use App\Traits\DB as DBHelper;
use App\Traits\Helper;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Str;

class BuildingController extends Controller
{
    use Crypt, Helper, DBHelper;

    const FLOOR_NAME = [
        -2 => 'منفی دو',
        -1 => 'منفی یک',
         0 => 'همکف',
         1 => 'طبقه اول',
         2 => 'طبقه دوم',
         3 => 'طبقه سوم',
         4 => 'طبقه چهارم',
         5 => 'طبقه پنجم',
         6 => 'طبقه ششم',
         7 => 'طبقه هفتم',
         8 => 'طبقه هشتم',
         9 => 'طبقه نهم',
        10 => 'طبقه دهم',
        11 => 'طبقه یازدهم',
        12 => 'طبقه دوازدهم',
        13 => 'طبقه سیزدهم',
        14 => 'طبقه چهاردهم',
        15 => 'طبقه پانزدهم',
        16 => 'طبقه شانزدهم',
        17 => 'طبقه هفدهم',
        18 => 'طبقه هجدهم',
        19 => 'طبقه نوزدهم',
        20 => 'طبقه بیستم',
        21 => 'طبقه بیست و یکم',
        22 => 'طبقه بیست و دوم',
    ];

    ### register
    public function register(Request $request)
    {
        try {
            $this->checkSign($request, ['token']);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }

        $building = (new Building())
            ->where('license_key', $request->license_key)
            ->first();

        // init
        $building = $building ?? new Building;
        $building->id     = null;
        $building->token  = $request->token;
        $building->name   = $request->building_name;
        $building->address= $request->building_address;
        $building->locale = $request->locale ?? 'fa';
        $building->currency= $request->currency ?? 'IRR';
        $building->lat    = $request->building_location_lat;
        $building->long   = $request->building_location_long;
        $building->creator = [
            'mobile' => $request->mobile,
            'name'   => $request->name,
            'type'   => $request->type,
            'phone'  => $request->phone,
            'address'=> $request->address,
        ];
        // save
        $building->save();

        $building->license_key = $this->licenseKey($building);
        $building->save();

        $now = date('Y-m-d H:i:s');

        $json = [
            'building_id' => $building->id,
            'license_key' => $building->license_key,
            'time' => $now,
            'sign' => sha1($building->id . $building->license_key . $now . env('APP_PKEY')),
        ];

        return response()->json($json, 200);
    }

    ### lite-register-store
    public function liteRegisterStore(Request $request)
    {
        $user = authUser();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'اطلاعات کاربری شما منقضی شده',
            ], 500);
        }

        if (empty($request->building_name) || empty($request->full_name)) {
            return response()->json([
                'status' => 'error',
                'message' => 'نام مدیر و مجتمع الزامی است',
            ], 500);
        }

        $res = false;

        DB::beginTransaction();

        //var_dump([$user->building_id, $request->building_id]); return [];
        $loadBuilding = false;
        $newUser = null;
        if ($request->building_id) {
            // try to match this user mobile and request building id
            $newUser = User::where('mobile', $user->mobile ?? -1)
                ->where('building_id', $request->building_id)
                ->where('role_id', 3)
                ->first();
            $loadBuilding = !!$newUser;
        }

        $building = $loadBuilding ? Building::find($request->building_id) : new Building;
        $building->id = $loadBuilding ? $building->id : $this->randomId('buildings');
        $building->name = $request->building_name ?? '';
        $building->address = $request->building_address ?? '';
        $building->unit_limit = 20;
        $building->token   = Str::random(128);
        $building->locale  = $request->locale ?? 'fa';
        $building->currency= $request->currency ?? 'IRR';
        $building->lat     = $request->building_location_lat ?? 0;
        $building->long    = $request->building_location_long ?? 0;
        $building->creator = [
            "name" => $request->full_name ?? $user->name ?? null,
            "type" => "حقیقی",
            "phone" => null,
            "mobile" => $user->mobile,
            "address" => $request->building_address,
        ];
        $building->license_key = $this->licenseKey($building);
        // save
        $building->save();

        // user already has another building and building is created now
        // or user already has another building
        if (!$loadBuilding && $user->building_id) {
            $newUser = new User;
            $newUser->id = User::randomId('users');
            $newUser->password = '';
            $newUser->mobile = $user->mobile;
            $newUser->email = $newUser->id . '@' . $building->id;

            $newUser->api_token = Str::random(80);
            $newUser->last_login = Carbon::now();
        } elseif (!$user->building_id) {
            $newUser = User::find($user->id);
        }

        $userId = $newUser->id;

        // save
        $newUser->type = 'حقیقی';
        $newUser->role_id = 3; // manager
        $newUser->admin = 1;
        $newUser->creator = 1;
        $newUser->local_user_id = $userId;
        $newUser->building_id = $building->id;
        $newUser->name = $request->full_name ?? $user->name;
        $newUser->address = $request->building_address;
        $newUser->save();

        // Auth::login($newUser, $remember = true);

        if ($loadBuilding) {
            return response()->json([
                'status' => 'ok',
                'message' => 'اطلاعات مجتمع با موفقیت ثبت شد',
                'user_id' => $userId,
                'token' => $newUser->api_token ?? null,
            ]);
        }

        DB::statement('SET foreign_key_checks = 0');

        // building_code
        $code = sha1($building->id . $building->license_key . '0' . $building->unit_limit . env('APP_PKEY'));
        DB::table('xxbuilding_code')->insert([
            'xbuilding_id' => $building->id,
            'xlicense_key' => $building->license_key,
            'xunit_limit' => $building->unit_limit,
            'xsecurity_code' => $code,
        ]);
        // block
        DB::table('xxblock')->insert([
            'xbuilding_id' => $building->id,
        ]);
        // unit_type
        DB::table('xxunit_type')->insert([
            'xbuilding_id' => $building->id,
        ]);
        // role_category
        DB::table('xxrole_category')->insert([
            'xbuilding_id' => $building->id,
        ]);
        // fund
        DB::table('xxfund')->insert([
            'xbuilding_id' => $building->id,
        ]);
        // debt_category
        $currentDcId = DB::table('xxdebt_category')->insertGetId([
            'xbuilding_id' => $building->id,
            'xdebt_type' => 1,
            'xdebtor_id' => 1,
            'xcycle_id' => 1,
            'xdebt_category_name' => 'شارژ جاری',
        ]);
        $civilDcId = DB::table('xxdebt_category')->insertGetId([
            'xbuilding_id' => $building->id,
            'xdebt_type' => 1,
            'xdebtor_id' => 2,
            'xcycle_id' => 2,
            'xdebt_category_name' => 'شارژ عمرانی',
        ]);

        DB::table('xxdebt_category')->insert([
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 2,
                'xdebtor_id' => 2,
                'xcycle_id' => null,
                'xdebt_category_name' => 'سند افتتاحیه',
                'xdebt_category_code' => 'first_document',
            ],
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 2,
                'xdebtor_id' => 1, // owner
                'xcycle_id' => null,
                'xdebt_category_name' => 'شارژ متفرقه',
                'xdebt_category_code' => 'etc',
            ],
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 2,
                'xdebtor_id' => 2, // resident
                'xcycle_id' => null,
                'xdebt_category_name' => 'شارژ متفرقه',
                'xdebt_category_code' => 'etc',
            ],
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 5,
                'xdebtor_id' => 1,
                'xcycle_id' => null,
                'xdebt_category_name' => 'قبض آب',
                'xdebt_category_code' => null,
            ],
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 5,
                'xdebtor_id' => 1,
                'xcycle_id' => null,
                'xdebt_category_name' => 'قبض برق',
                'xdebt_category_code' => null,
            ],
            [
                'xbuilding_id' => $building->id,
                'xdebt_type' => 5,
                'xdebtor_id' => 1,
                'xcycle_id' => null,
                'xdebt_category_name' => 'قبض گاز',
                'xdebt_category_code' => null,
            ],
        ]);

        // expense_category
        DB::table('xxexpense_category')->insert([
            [
                'xbuilding_id' => $building->id,
                'xdebt_category_id' => $currentDcId,
                'xexpense_sub_category_id' => 0,
                'xaccount_general_id' => 6111, // check with rahele
                'xexpense_category_name' => 'هزینه آب',
                'xtype' => 'expense',
            ], [
                'xbuilding_id' => $building->id,
                'xdebt_category_id' => $currentDcId,
                'xexpense_sub_category_id' => 0,
                'xaccount_general_id' => 6111, // check with rahele
                'xexpense_category_name' => 'هزینه برق',
                'xtype' => 'expense',
            ], [
                'xbuilding_id' => $building->id,
                'xdebt_category_id' => $currentDcId,
                'xexpense_sub_category_id' => 0,
                'xaccount_general_id' => 6111, // check with rahele
                'xexpense_category_name' => 'هزینه گاز',
                'xtype' => 'expense',
            ], [
                'xbuilding_id' => $building->id,
                'xdebt_category_id' => $civilDcId,
                'xexpense_sub_category_id' => 0,
                'xaccount_general_id' => 6112, // check with rahele
                'xexpense_category_name' => 'هزینه بیمه آتش‌سوزی',
                'xtype' => 'expense',
            ],
        ]);

        // message
        $defaultMsg = Message::find(0);
        $msg = new Message();
        $msg->id = null;
        $msg->user_id = $user->id;
        $msg->thread_code = rand(0, PHP_INT_MAX);
        $msg->message_title = $defaultMsg->message_title;
        $msg->message_body = $defaultMsg->message_body;
        $msg->message_priority = $defaultMsg->message_priority ?? 'normal';
        $msg->save();

        $res = true;
        DB::commit();

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? 'اطلاعات مجتمع با موفقیت ثبت شد' : 'ثبت اطلاعات با مشکل مواجه شد',
            'user_id' => $userId,
            'token' => $newUser->api_token ?? null,
        ], $res ? 200 : 500);
    }

    ### lite-structure-get
    public function liteStructureGet(Request $request)
    {
        $user = authUser();

        $res = $building = [];
        DB::table('buildings AS b')
            ->select('u.*', 'f.*', 'b.id AS building_id', 'b.name', 'b.address', 'b.creator', 'xuser_unit_id', 'xuser_unit_type_id', 'uu.xuser_id', 'xmobile', 'xfull_name', 'u.xarea', 'u.xresident')
            ->join('xxuser AS us', 'us.xbuilding_id', 'b.id')
            ->leftJoin('xxunit AS u', 'b.id', 'u.xbuilding_id')
            ->leftJoin('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
            ->leftJoin('xxuser_unit AS uu', 'uu.xunit_id', 'u.xunit_id')
            ->where('b.id', $user->building_id)
            ->orderBy('u.xfloor_id')
            ->orderBy('u.xunit_id')
            ->get()
            ->each( function ($row) use(&$res, &$building) {
                // $res['creator'] = json_decode($res['creator'], true);
                $building['id'] = $row->building_id;
                $building['name'] = $row->name;
                $building['address'] = $row->address;
                $building['creator'] = json_decode($row->creator, true)['name'] ?? null;
                $res[ $row->xfloor_id ][ 'floor_id' ] = $row->xfloor_id;
                $res[ $row->xfloor_id ][ 'floor_name' ] = $row->xfloor_name;
                $res[ $row->xfloor_id ][ 'units' ][] = [
                    "unit_id" => $row->xunit_id,
                    "unit_name" => $row->xname,
                    "user_unit_id" => $row->xuser_unit_id ?? 1,
                    "user_unit_type" => $row->xuser_unit_type_id ?? 1,
                    "user_id" => $row->xuser_id ?? null,
                    "mobile" => $row->xmobile ?? null,
                    "full_name" => $row->xfull_name ?? null,
                    "footage" => $row->xarea,
                    "resident_count" => $row->xresident,
                ];
            });

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            "data_load_time" => date("Y-m-d H:i:s"),
            'building' => $building,
            'data' => array_values($res),
            'message' => $res ? '' : 'اطلاعات واحدها ثبت نشده است',
        ]);
    }

    ### lite-structure-get
    public function liteIncompleteBuildingGet(Request $request)
    {
        $user = authUser();

        $building = DB::table('buildings AS b')
            ->select('id AS building_id', 'b.name', 'b.address', 'b.creator')
            ->join('xxuser AS us', 'us.xbuilding_id', 'b.id')
            ->where('us.xmobile', $user->mobile)
            ->where('sync_no', 0)
            ->whereNull('unit_count')
            ->orderBy('b.created_at', 'DESC')
            ->first();

        if ($building) {
            $building->creator = json_decode($building->creator, true)['name'] ?? null;
        }

        return response()->json([
            'status' => 'ok',
            'building' => $building ?? [],
            'message' => '',
        ]);
    }

    ### lite-structure-store
    public function liteStructureStore(Request $request)
    {
        $user = authUser();

        $floorCount = (int) $request->floor_count;
        $startFloor = (int) ($request->start_floor['value'] ?? $request->start_floor);
        // return response()->json($request->unit, 500);
        $block = [];
        $unitCnt = 0;

        for ($i = $startFloor; $i < $floorCount + $startFloor; $i++) {
            $start = (int)($request->unit[$unitCnt][0] ?? 0);
            $end = (int)($request->unit[$unitCnt][1] ?? 0) ?: $start;
            if ($end < $start) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'شماره بندی واحدها غلط می‌باشد',
                ], 500);
            }
            $unitCnt++;
            if (!$start && !$end) {
                continue;
            }
            for ($j = $start; $j <= $end; $j++) {
                $block[$i][$j] = self::FLOOR_NAME[$i] ?? ('طبقه ' . ($i + $startFloor));
            }
        }

        if (!$unitCnt || empty($block)) {
            return response()->json([
                'status' => 'error',
                'message' => 'اطلاعات وارد شده صحیح نمی‌باشد',
            ], 500);
        }

        if (count(Arr::flatten($block)) > 150) {
            return response()->json([
                'status' => 'error',
                'message' => 'تعداد واحدها محدود به ۱۵۰ واحد است',
            ], 500);
        }

        DB::beginTransaction();
        try {

            // DB::rollBack();
            // return response()->json([
            //     'status' => 'error',
            //     'message' => print_r($block, 1),
            // ], 500);

            DB::statement('SET foreign_key_checks = 0');

            // clean floor and unit if exists
            // for security resons first check if no user assigned
            $exists = User::select('id')
                ->where('building_id', $user->building_id)
                ->where('role_id', 2)
                ->exists();
            if ($exists) {
                throw new \Exception('برای این ساختمان قبلا ساکن تعریف شده.' . $user->building_id);
            }
            // delete items
            DB::table('xxunit')
                ->where('xbuilding_id', $user->building_id)
                ->delete();
            DB::table('xxblock_floor')
                ->where('xbuilding_id', $user->building_id)
                ->delete();
            DB::table('xxfloor')
                ->where('xbuilding_id', $user->building_id)
                ->delete();

            $blockId = DB::table('xxblock')->where([
                'xbuilding_id' => $user->building_id,
            ])->value('xblock_id');

            $unitTypeId = DB::table('xxunit_type')->where([
                'xbuilding_id' => $user->building_id,
            ])->value('xunit_type_id');

            $cnt = 0;
            foreach ($block as $floor => $unitList) {
                usleep(20000);
                // $floorId = $this->randomId('xxfloor');
                // check it again -> 2023-06-13
                $floorId = DB::table('xxfloor')->insertGetId([
                    // 'xfloor_id' => $floorId,
                    'xbuilding_id' => $user->building_id,
                    'xfloor_name' => array_values($unitList)[0] ?? '--',
                ]);

                DB::table('xxblock_floor')->insert([
                    'xbuilding_id' => $user->building_id,
                    'xblock_id' => $blockId,
                    'xfloor_id' => $floorId,
                ]);
                // store units
                foreach ($unitList as $unit => $floorName) {
                    usleep(5000);
                    DB::table('xxunit')->insert([
                        'xbuilding_id' => $user->building_id,
                        'xblock_id' => $blockId,
                        'xfloor_id' => $floorId,
                        'xunit_type_id' => $unitTypeId,
                        'xname' => 'واحد ' . $unit,
                    ]);
                    $cnt++;
                }
            }

            $building = Building::find($user->building_id);
            $building->unit_count = $cnt;
            $building->save();

        } catch (\Exception $e) {
            \Log::error($e->getMessage() . "\n" . $e->getTraceAsString());
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getCode() ? 'خطا در ثبت اطلاعات! لطفا مجددا سعی کنید.' : $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        };

        DB::commit();

        return response()->json([
            'status' => 'ok',
            'message' => "اطلاعات {$unitCnt} واحد با موفقیت ثبت شد",
        ], 200);
    }

    public function prepare(Request $request)
    {
        try {
            $this->checkSign($request, ['building_id', 'license_key', 'sync_no', 'version', 'unit_count']);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }

        $inpDate = date_create_from_format('Y-m-d H:i:s', $request->time);
        $diff = date_diff($inpDate, date_create());
        if ($diff->days > 1) {
            return response()->json([
                'error' => 'invalid time',
            ], 400);
        }

        $building = (new Building())
            ->where('id', $request->building_id)
            ->first();

        if (!$building) {
            return response()->json([
                'error' => 'building not found',
            ], 404);
        }

        if ($building->license_key != $request->license_key) {
            return response()->json([
                'error' => 'invalid license key',
            ], 400);
        }

        if ($building->unit_limit < $request->unit_count) {
            // return response()->json([
            //     'error' => 'unit limit exceeded',
            // ], 400);
        }

        if ($building->sync_no != $request->sync_no && !in_array($request->building_id, json_decode(env('STAGING_BUILDING_ID', '[]'), true))) {
            return response()->json([
                'error' => 'invalid sync number',
            ], 400);
        }

        app()->setLocale($building->locale);

        if (empty($building->unit_count) && $request->unit_count) {
            $building->unit_count = $request->unit_count;
        }
        $now = date('Y-m-d H:i:s');
        $building->sync_no = $request->sync_no + 1;
        $building->sync_date = $now;
        $building->save();

        $json = [
            'building_id' => $building->id,
            'sync_no' => $building->sync_no,
            'unit_limit' => $building->unit_limit,
            'time' => $now,
            'sign' => sha1($building->id . $building->sync_no . $building->unit_limit . $now . env('APP_PKEY')),
        ];

        return response()->json($json, 200);
    }
}
