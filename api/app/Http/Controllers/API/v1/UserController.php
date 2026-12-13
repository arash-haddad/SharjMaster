<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountSummary;
use App\Models\Building;
use App\Models\User;
use App\Models\Config;
use App\Models\Chart;
use App\Models\Credit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Traits\Crypt;
use App\Traits\DB as DBTrait;

class UserController extends Controller
{
    use Crypt, DBTrait;

    ### register
    public function register(Request $request)
    {
        $building = Building::find($request->building_id);

        if (!$building) {
            return response()->json([
                'status' => 'error',
                'message' => 'building not found',
            ], 404);
        }

        foreach ($request->user_id as $key => $user_id) {
            try {
                // init
                $user = new User;
                $user->id = null;
                $user->role_id = 2;
                $user->password = '';
                $user->building_id = $request->building_id;
                $user->local_user_id = $request->user_id[$key];
                $user->email = $request->user_id[$key] . '@' . $request->building_id;
                $user->name = $request->full_name[$key];
                $user->nick_name = $request->nick_name[$key];
                $user->type = $request->type[$key];
                $user->address = $request->address[$key];
                $user->mobile = $request->mobile[$key];
                $user->phone = $request->phone[$key];
                $user->admin = $request->admin[$key];
                $user->creator = $request->creator[$key];
                // save
                $res = $user->save();
            } catch (\Throwable $e) {
                $failed[$user_id] = env('APP_ENV') == 'production' ? $e->getCode() : $e->getMessage();
            }
        }

        $json = [
            'failed' => $failed ?? [],
            'uuid' => self::uuid(),
            'time' => date('Y-m-d H:i:s'),
        ];
        $json['sign'] = sha1($json['uuid'] . $json['time'] . env('APP_KEY'));

        return response()->json($json, 200);
    }

    ### lite-register-get
    public function liteRegisterGet(Request $request)
    {
        $user = authUser();

        $list = [];
        DB::table('xxunit AS u')
            ->select(['f.xfloor_id', 'xfloor_name', 'u.xunit_id', 'u.xname AS xunit_name', 'uu.xuser_unit_type_id', 'us.xuser_id', 'us.xfull_name', 'xmobile'])
            ->join('xxfloor AS f', 'f.xfloor_id', 'u.xfloor_id')
            ->leftJoin('xxuser_unit AS uu', 'u.xunit_id', 'uu.xunit_id')
            ->leftJoin('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->leftJoin('xxfirst_document AS fd', function ($q) {
                $q->on('u.xunit_id', 'fd.xunit_id')
                  ->on('us.xuser_id', 'fd.xuser_id');
            })
            ->where('u.xbuilding_id', $user->building_id)
            ->orderBy('u.xunit_id')
            ->orderBy('uu.xuser_unit_type_id')
            ->get()
            ->each(function ($row) use(&$list) {

                $list[ $row->xfloor_id ]['floor_id'] = $row->xfloor_id;
                $list[ $row->xfloor_id ]['floor_name'] = $row->xfloor_name;
                $list[ $row->xfloor_id ]['units'][ $row->xunit_id ]['unit_id'] = $row->xunit_id;
                $list[ $row->xfloor_id ]['units'][ $row->xunit_id ]['unit_name'] = $row->xunit_name;
                $list[ $row->xfloor_id ]['units'][ $row->xunit_id ]['users'][] = [
                    "user_unit_type" => $row->xuser_unit_type_id,
                    "user_id" => $row->xuser_id,
                    "fullname" => $row->xfull_name,
                    "mobile" => $row->xmobile,
                ];
            });

        foreach ($list as $k => $unit) {
            $list[$k]['units'] = array_values($list[$k]['units']);
        }
        $list = array_values($list);

        # inital balance
        $initBalance = DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->value('xinitial_balance');

        return response()->json([
            'status' => 'ok',
            'initial_balance' => $initBalance,
            'data' => $list,
            'message' => '',
        ]);
    }

    ### lite-register-store
    public function liteRegisterStore(Request $request)
    {
        $user = authUser();

        $res = [];

        try {
            DB::transaction( function () use (&$res, $user, $request) {
                $res = [];
                foreach($request->data ?? [] as $row) {
                    // find parallel inserts for user_unit
                    if (empty($row['user_unit_id']) && !empty($row['mobile'])) {
                        $unitName = DB::table('xxuser_unit AS uu')
                            ->join('xxunit AS u', 'uu.xunit_id', 'u.xunit_id')
                            ->where('u.xunit_id', $row['unit_id'])
                            ->where('xuser_unit_type_id', $row['user_unit_type'])
                            ->where('xuser_unit_status_id', 1)
                            ->where('u.xbuilding_id', $user->building_id)
                            ->value('xname');
                        if ($unitName) {
                            $res[ $row['unit_id'] ] = "اطلاعات {$unitName} همزمان تغییر کرده است.";
                            continue;
                        }
                    }
                    // if record updated after our load time
                    if ($row['user_unit_id'] ?? false) {
                        $unitName = DB::table('xxuser_unit AS uu')
                            ->join('xxunit AS u', 'uu.xunit_id', 'u.xunit_id')
                            ->where('xuser_unit_id', $row['user_unit_id'])
                            ->where('xuser_unit_updated_at', '>', $request->data_load_time)
                            ->where('u.xbuilding_id', $user->building_id)
                            ->value('xname');
                        if ($unitName) {
                            $res[ $row['unit_id'] ] = "اطلاعات {$unitName} همزمان تغییر کرده است.";
                            continue;
                        }
                    }

                    // fetch data for security
                    $row['user_unit_id'] = DB::table('xxuser_unit AS uu')
                        ->join('xxunit AS u', 'uu.xunit_id', 'u.xunit_id')
                        ->where('xuser_unit_id', $row['user_unit_id'])
                        ->where('u.xbuilding_id', $user->building_id)
                        ->value('xuser_unit_id');

                    // empty name and mobile
                    if (empty($row['full_name']) && empty($row['mobile'])) {
                        // delete user_unit if exists
                        if ($row['user_unit_id'] ?? false) {
                            DB::table('xxuser_unit')
                                ->where('xuser_unit_id', $row['user_unit_id'])
                                ->delete();
                        }
                        continue;
                    };

                    // mobile number validation
                    if ($row['full_name'] && !preg_match('/^09\d{9}$/', $row['mobile'])) {
                        $res = "شماره موبایل {$row['full_name']} اشتباه می‌باشد";
                        throw new \Exception($res);
                    };
                    // find user by mobile
                    if (empty($row['user_id']) && $row['mobile']) {
                        $row['user_id'] = DB::table('xxuser')
                                ->where('xmobile', $row['mobile'])
                                ->where('xbuilding_id', $user->building_id)
                                ->value('xuser_id');
                    }

                    if ($row['user_id']) {

                        User::where('local_user_id', $row['user_id'])
                            ->where('building_id', $user->building_id)
                            ->update([
                                'mobile' => $row['mobile'],
                                'name' => $row['full_name'],
                            ]);

                    } else {
                        // create user
                        $newUser = new User;
                        $newUser->id = User::randomId('users');
                        $newUser->role_id = 2; // customer
                        $newUser->password = '';
                        $newUser->building_id = $user->building_id;
                        $newUser->local_user_id = $newUser->id;
                        $newUser->email = $newUser->id . '@' . $user->building_id;
                        $newUser->name = $row['full_name'];
                        $newUser->type = 'حقیقی';
                        $newUser->mobile = $row['mobile'];
                        $newUser->admin = 0;
                        $newUser->creator = 0;
                        // save
                        $newUser->save();
                        $row['user_id'] = $newUser->id;
                    }

                    $payload = [
                        'xuser_id' => $row['user_id'],
                        'xunit_id' => $row['unit_id'],
                        'xuser_unit_type_id' => $row['user_unit_type'],
                        'xuser_unit_status_id' => 1,
                        'xstart_date' => date('Y-m-d', strtotime('-366 day')),
                    ];

                    if ($row['user_unit_id'] ?? false) {
                        DB::table('xxuser_unit')
                            ->where('xuser_unit_id', $row['user_unit_id'])
                            ->update($payload);
                    } else {
                        DB::table('xxuser_unit')
                            ->insert($payload);
                    }
                }

                $res = $res ?: true;
            }, 2);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getCode() ? "خطای نامشخص - code: " . $e->getCode() . ' / ' . $e->getMessage() : $e->getMessage(),
            ]);
        }

        $msg = 'اطلاعات واحدها با موفقیت ثبت شد';
        if (is_array($res)) {
            $msg = implode("\n", $res);
        } elseif (empty($res)) {
            $msg = "خطا در ثبت اطلاعات";
        }

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $msg,
        ]);
    }

    ### firebaseToken
    public function firebaseToken(Request $request)
    {
        $user = authUser();
        User::query()
            ->where('mobile', $user->mobile)
            ->get()
            ->map(function ($user) use ($request) {
                $tokens = $user->firebase_token;
                $tokens[] = $request->token;
                $user->firebase_token = array_unique($tokens);
                $user->save();
            });
        return response()->json(['status' => 'success']);
    }

    ### profile
    public function profile(Request $request)
    {
        $user = authUser();

        $profile = filter($user->toArray(), ["id", "role_id", "building_id", "local_user_id", "name", "nick_name", "mobile", "phone",
            "real_email", "avatar", "settings"]);
        $profile['account_code'] = $user->email;
        $profile['settings']['locale'] = $user->settings['locale'] ?? $user->building->locale ?? 'en';
        $profile['currency'] = $user->building->currency;
        $profile['locale_currency'] = __('shm.currency.' . $user->building->currency);
        $profile['settings']['locale_list'] = json_decode(Config::get('locale_list'), true);
        $profile['units'] = [];
        AccountSummary::distinct('unit_name')
            ->where('building_id', $user->building_id)
            ->where('user_id', $user->local_user_id)
            ->limit(6)
            ->pluck('unit_name')
            ->each(function ($uName, $key) use (&$profile) {
                $profile['units'][floor($key / 3)][] = $uName;
            });

        return response()->json([
            'status' => 'success',
            'profile' => $profile,
            'alert' => $user->id == 1000 ? [
                // ['type' => 'info', 'message' => 'شما ۵ پیام جدید دارید.'],
                // ['type' => 'warning', 'message' => 'مهلت پرداخت شما رو به اتمام است.'],
            ] : [],
            'id' => $user->id,
        ]);
    }

    ### dashboard
    public function dashboard(Request $request)
    {
        $user = authUser();

        // show chart if user has permission
        if ($user->building->show_charts) {
            $subTitle = $user->building->locale_report_start_date ?
                __('shm.title.from_date', ['date' => $user->building->locale_report_start_date]) : '';
            // Expense Chart by Expense Category
            $charts[0]['title'] = __('shm.title.chart_expense_by_category');
            $charts[0]['sub-title'] = $subTitle;
            $charts[0]['data'] = Chart::getExpensePieByCategory($user->building_id);
            // Expense Chart by Income Category
            $charts[1]['title'] = __('shm.title.chart_expense_by_income');
            $charts[1]['sub-title'] = $subTitle;
            $charts[1]['data'] = Chart::getExpensePieByIncome($user->building_id);
        }

        $credit = Credit::getCredit($user->building_id, $user->local_user_id);
        $debt = AccountSummary::getDebt($user->building_id, $user->local_user_id);
        $debtCount = AccountSummary::debtCount($user->building_id, $user->local_user_id);
        //todo: correct this
        $lastMonth = AccountSummary::getDebt($user->building_id, $user->local_user_id);

        return response()->json([
            'status' => 'success',
            'statistics' => [
                [
                    'title' => 'بدهکاری',
                    'value' => $debt ? _C($debt) : '---',
                    'icon' => 'ActivityIcon',
                ],
                $credit ?
                    [
                        'title' => 'بستانکاری',
                        'value' => _C($credit),
                        'icon' => 'StarIcon',
                    ] :
                    [
                        'title' => 'تعداد واحد',
                        'value' => $user->user_unit_count ? _N($user->user_unit_count) : '---',
                        'icon' => 'HomeIcon',
                    ],
                [
                    'title' => 'هزینه ماه جاری',
                    'value' => $lastMonth ? _C($lastMonth) : '---',
                    'icon' => 'ZapIcon',
                ],
                [
                    'title' => 'تعداد صورت‌حساب',
                    'value' => $debtCount ? _N($debtCount) . ' عدد' : '---',
                    'icon' => 'TrelloIcon',
                ],
            ],
            'charts' => $charts ?? [],
        ]);
    }

    ### updateProfile
    public function updateProfile(Request $request)
    {
        $user = authUser();
        $userRec = User::where('id', $user->id)->first();
        $res = $userRec->update([
            'name' => $request->name,
            'real_email' => $request->email,
            'settings.locale' => $request->locale,
        ]);

        return response()->json([
            'status' => $res ? 'ok' : 'error',
            'message' => $res ? null : 'ثبت با خطا مواجه شد',
        ], $res ? 200 : 500);
    }

    ### updatePhoto
    public function updatePhoto(Request $request)
    {
        $user = authUser();

        request()->validate([
            'file' => 'required|file|mimes:jpeg,jpg,png'
        ]);

        $file = $request->file('file');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = $user->id . '-' . sha1($user->mobile . env('APP_KEY'));
            $file->storeAs('public/user/profile', $fname, 'local');
            $user->avatar = "/storage/user/profile/{$fname}";
            $user->save();
        }

        return response()->json([
            'status' => 'success',
            'avatar' => $user->avatar ?? null,
        ]);
    }
}
