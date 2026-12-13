<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Resources\Debt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();
        $search = $request->search;

        $data = DB::table('xxuser')
            ->where('xbuilding_id', $user->building_id)
            ->where('xadmin', 0)
            ->when($search, function ($q, $search) {
                $q->where('xfull_name', 'like', '%' . trim($search) . '%');
            })
            ->orderBy('xfull_name')
            ->get()
            ->map(function ($row) {
                $res = [
                    'user_id' => $row->xuser_id,
                    'name' => $row->xfull_name,
                    'mobile' => $row->xmobile,
                ];
                return $res;
            });

        return response()->json([
            'status' => 'success',
            'list' => $data,
        ]);
    }

    ### init (first init)
    public function init(Request $request)
    {
        $user = authUser();

        $userId = $request->user_id ?? 0;
        $name = trim($request->name);
        $mobile = trim($request->mobile);
        $unitId = $request->unit_id;
        $uutId = $request->user_unit_type_id;
        $debt = $request->debt;

        if ($mobile && !isMobile($mobile)) {
            return response()->json([
                'status' => 'error',
                'message' => 'تلفن همراه وارد شده اشتباه می‌باشد.',
            ], 500);
        }
        if (!$name) {
            return response()->json([
                'status' => 'error',
                'message' => 'لطفا نام را وارد کنید.',
            ], 500);
        }

        DB::beginTransaction();

        if ($userId) {
            //find duplicate name / mobile
            $duplicate = DB::table('users')
                ->where('building_id', $user->building_id)
                ->where('id', '<>', $userId)
                ->where('role_id', 2)
                ->when($mobile, function ($q, $mobile) {
                    $q->where('mobile', $mobile);
                }, function ($q) use ($name) {
                    $q->whereRaw('REPLACE(name, " ", "") = ?', [str_replace(' ', '', $name)]);
                })
                ->count();

            if ($duplicate) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'امکان ویرایش وجود ندارد. این ساکن را حذف کرده سپس مجدد ثبت کنید.',
                ], 500);
            }

            // update or insert after change
            $preData = User::where('building_id', $user->building_id)
                ->where('id', $userId)
                ->first();
            // if another similar mobile exists in another unit and both name and mobile changed
            // I unset $userId to create a new user
            if ($preData && $preData->mobile != $mobile && $preData->name != $name) {
                $userId = null;
            }

        } else {
            $userId = DB::table('users')
                ->where('building_id', $user->building_id)
                ->where('role_id', 2)
                ->when($mobile, function ($q, $mobile) {
                    $q->where('mobile', $mobile);
                }, function ($q) use ($name) {
                    $q->whereRaw('REPLACE(name, " ", "") = ?', [str_replace(' ', '', $name)]);
                })
                ->value('id');
        }

        if ($userId) {
            // update
            $payload['name'] = $name;
            if ($mobile)
                $payload['mobile'] = $mobile;

            User::where('building_id', $user->building_id)
                ->where('id', $userId)
                ->update($payload);

        } else {
            // insert
            $newUser = new User();
            $newUser->id = null;
            $newUser->role_id = 2; // customer
            $newUser->password = '';
            $newUser->building_id = $user->building_id;
            $newUser->name = $name;
            $newUser->type = 'حقیقی';
            $newUser->mobile = $mobile;
            $newUser->admin = 0;
            $newUser->creator = 0;
            $newUser->save();

            $newUser->local_user_id = $newUser->id;
            $newUser->email = $newUser->id . '@' . $user->building_id;
            $newUser->save();

            $userId = $newUser->id;
        }

        $fdId = DB::table('xxfirst_document AS fd')
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'fd.xdebt_category_id')
            ->where('dc.xdebt_category_code', 'first_document')
            ->where('dc.xbuilding_id', $user->building_id)
            ->where('fd.xuser_id', $userId)
            ->where('fd.xunit_id', $unitId)
            ->value('fd.xfirst_document_id');

        $dcId = DB::table('xxdebt_category')
            ->where('xbuilding_id', $user->building_id)
            ->where('xdebt_category_code', 'first_document')
            ->value('xdebt_category_id');

        if ($fdId) {
            DB::table('xxfirst_document')
                ->where('xfirst_document_id', $fdId)
                ->update([
                    'xdebt' => $debt,
                ]);
        } else {
            DB::table('xxfirst_document')
                ->insert([
                    'xunit_id' => $unitId,
                    'xuser_id' => $userId,
                    'xdebt' => $debt,
                    'xuser_unit_status_id' => 1,
                    'xdebt_category_id' => $dcId,
                ]);
        }
        // create user_unit if not exists
        $uuId = DB::table('xxuser_unit AS uu')
            ->join('xxunit AS u', 'u.xunit_id', 'uu.xunit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            //->where('us.xuser_id', $userId)
            ->where('uu.xuser_unit_status_id', 1)
            ->where('uu.xuser_unit_type_id', $request->user_unit_type_id)
            ->where('u.xunit_id', $unitId)
            ->value('uu.xuser_unit_id');

        if (!$uuId) {
            $payload = [
                'xuser_id' => $userId,
                'xunit_id' => $request->unit_id,
                'xuser_unit_type_id' => $request->user_unit_type_id,
                'xuser_unit_status_id' => 1,
                'xstart_date' => date('Y-m-d', strtotime('-366 days')),
            ];
            $res = DB::table('xxuser_unit')
                ->insert($payload);
        } else {
            DB::table('xxuser_unit')
                ->where('xuser_unit_id', $uuId)
                ->update([
                    'xuser_id' => $userId,
                    'xunit_id' => $request->unit_id,
                    'xuser_unit_type_id' => $request->user_unit_type_id,
                ]);
        }

        // return response()->json([
        //     'status' => 'error',
        //     'data' => [
        //         'uuid' => $uuId,
        //     ],
        // ], 500);
        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات ساکن با موفقیت به روز شد',
        ]);
    }

    ### store
    public function update(Request $request)
    {
        $user = authUser();

        $userId = $request->user_id;
        $name = $request->name;
        $mobile = $request->mobile;

        $userRec = User::where('building_id', $user->building_id)
            ->where('id', $userId)
            ->first();

        DB::beginTransaction();

        try {
            if (empty($userRec)) {
                throw new \Exception('ساکن یافت نشد');
            }
            // find a user with this mobile
            $duplicate = User::where('building_id', $user->building_id)
                ->where('id', '<>', $userId)
                ->where('role_id', 2)
                ->where('mobile', $mobile ?: -1) // prevent empty mobile
                ->exists();
            if ($duplicate) {
                throw new \Exception('تلفن همراه تکراری است');
            }

            $userRec->name = $name ?? $userRec->name;
            $userRec->mobile = $mobile;
            //todo: check duplicated mobiles
            $userRec->save();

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
        ]);
    }

    ### detail
    public function detail(Request $request)
    {
        $user = authUser();
        $mobile = $request->mobile;

        $data = User::select('name AS full_name', 'id AS user_id')
            ->where('building_id', $user->building_id)
            ->where('mobile', $mobile)
            ->where('role_id', 2)
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
