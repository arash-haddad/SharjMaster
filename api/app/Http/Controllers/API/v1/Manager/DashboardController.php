<?php

namespace App\Http\Controllers\API\v1\Manager;

use App\Http\Controllers\Controller;
use App\Models\Building as BuildingModel;
use App\Models\Message;
use App\Traits\MessageTrait;
use App\Models\User;
use App\Resources\Building;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    ### index
    public function index(Request $request)
    {
        $user = authUser();
        // redirect to
        $ready = BuildingModel::where('id', $user->building_id)
            ->value('ready');

        if (!$ready) {
            return response()->json([
                'status' => 'redirect',
                'url' => 'create-building',
            ], 303);
        }

        $progressPercent = Building::progress($user->building_id)['percent'];

        // read fund inventory
        $income = DB::table('xxfund AS f')
            ->selectRaw('IFNULL(xinitial_balance, 0) + IFNULL(SUM(xfee), 0) AS sm')
            ->leftJoin('xxincome AS i', 'f.xfund_id', 'i.xfund_id')
            ->where('f.xbuilding_id', $user->building_id)
            ->value('sm');

        $paidExpense = DB::table('xxfund AS f')
            ->selectRaw('IFNULL(SUM(xexpense_fee), 0) AS sm')
            ->leftJoin('xxexpense AS e', 'f.xfund_id', 'e.xfund_id')
            ->where('f.xbuilding_id', $user->building_id)
            ->where('xpayment', 1)
            ->value('sm');

        // count units
        $unitCount = DB::table('xxunit')
            ->where('xbuilding_id', $user->building_id)
            ->count();

        // debt sum
        // $updsSum = DB::table('xxuser_paid_detail AS upd')
        //     ->selectRaw('xuser_unit_debt_id, SUM(xshare) AS xuser_paid')
        //     ->groupBy('xuser_unit_debt_id')
        //     ->toSql();

        $udSum = 0;

        // top debtors
        $topDebtor = DB::table('xxunit AS u')
            ->selectRaw('us.xuser_id AS user_id, us.xfull_name AS name, us.xmobile AS mobile, IFNULL(SUM(uud.xdebt_share), 0) - IFNULL(SUM(uud.xuser_paid), 0) AS debt')
            ->join('xxunit_debt AS ud', 'u.xunit_id', 'ud.xunit_id')
            ->leftJoin('xxuser_unit_debt AS uud', 'ud.xunit_debt_id', 'uud.xunit_debt_id')
            // ->leftJoin(DB::Raw("($updsSum) AS upds"), "uud.xuser_unit_debt_id", "upds.xuser_unit_debt_id")
            ->join('xxuser_unit AS uu', 'uu.xuser_unit_id', 'uud.xuser_unit_id')
            ->join('xxuser AS us', 'us.xuser_id', 'uu.xuser_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->groupBy('us.xuser_id')
            ->orderBy('debt', 'DESC')
            ->having('debt', '>', 0)
            ->get()
            ->map(function($row) use (&$udSum) {
                $udSum += $row->debt;
                $row->debt = _C($row->debt);
                return $row;
            });

        $debtCount = $topDebtor->count();
        $topDebtor = $topDebtor->take(3);

        // messages
        $messageList = Message::where('users.building_id', $user->building_id)
            ->select('messages.id as message_id', 'messages.user_id', 'name', 'messages.created_at AS message_date',
                'message_title', 'message_body AS message', 'message_priority')
            ->join('users', 'users.id', 'messages.user_id')
            ->orderBy('messages.created_at', 'desc')
            ->limit(3)
            ->get();

        $initialBalance = DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->value('xinitial_balance');

        return response()->json([
            'status' => 'success',
            'progress' => $progressPercent,
            'fund_inventory' => _C($income - $paidExpense),
            'initial_balance' => $initialBalance,
            'box' => [
                [
                    'icon' => 'Home',
                    'color' => '#7367F0',
                    'title' => _N($unitCount) . ' واحد',
                    'sub_title' => 'تعداد واحدها',
                ],
                [
                    'icon' => 'People',
                    'color' => '#28C76F',
                    'title' => $debtCount  ? _N($debtCount) . ' نفر' : '---',
                    'sub_title' => 'تعداد بدهکاران',
                ],
                [
                    'icon' => 'Money',
                    'color' => '#EA5455',
                    'title' => _C($udSum),
                    'sub_title' => 'مجموع مانده بدهی',
                ],
            ],
            'debtor_list' => [
                'icon' => 'list',
                'color' => '#FF9F43',
                'title' => count($topDebtor) . ' بدهکار اول',
                'header' => [
                    'name' => 'نام',
                    'debt' => 'مبلغ بدهی',
                ],
                'list' => $topDebtor,
            ],
            'message_list' => [
                'icon' => 'Clipboard',
                'color' => '#00CFE8',
                'title' => 'اطلاعیه‌ها',
                'list' => $messageList,
            ],
        ]);
    }

    ### is-ready
    public function is_ready()
    {
        $user = authUser();

        $ready = BuildingModel::find($user->building_id)->isReady();

        return response()->json([
            'status' => 'success',
            'ready' => $ready,
        ]);
    }

    ### set-ready
    public function set_ready(Request $request)
    {
        $user = authUser();
        $initialBalance = preg_replace('/[^\d]+/', '', $request->initial_balance);

        //prevent duplicate request
        $ready = BuildingModel::where('id', $user->building_id)
            ->value('ready');


        DB::beginTransaction();

        # update initial balance
        DB::table('xxfund')
            ->where('xbuilding_id', $user->building_id)
            ->update([
                'xinitial_balance' => $initialBalance,
            ]);

        if ($ready) {
            DB::commit();
            return response()->json([
                'status' => 'success',
                'ready' => !!$ready,
            ]);
        }

        DB::table('xxfirst_document AS fd')
            ->join('xxuser_unit AS uu', function ($q) {
                $q->on('fd.xuser_id', 'uu.xuser_id');
                $q->on('fd.xunit_id', 'uu.xunit_id');
            })
            ->join('xxdebt_category AS dc', 'dc.xdebt_category_id', 'fd.xdebt_category_id')
            ->where('dc.xbuilding_id', $user->building_id)
            ->where('fd.xdebt', '>', 0)
            ->orderBy('fd.xfirst_document_id')
            ->each(function ($row) {
                $udId = DB::table('xxunit_debt')
                    ->insertGetId([
                        'xunit_id' => $row->xunit_id,
                        'xdebt_category_id' => $row->xdebt_category_id,
                        'xdebt_name' => $row->xdebt_category_name,
                        'xdebt' => $row->xdebt,
                        'xdebt_start' => Carbon::now(),
                        'xdebt_end' => Carbon::now(),
                    ]);

                DB::table('xxuser_unit_debt')
                    ->insert([
                        'xuser_unit_id' => $row->xuser_unit_id,
                        'xunit_debt_id' => $udId,
                        'xdebt_day' => 1,
                        'xdebt_share' => $row->xdebt,
                    ]);
            });

        $ready = BuildingModel::where('id', $user->building_id)
            ->whereNull('ready')
            ->update([
                'ready' => date('Y-m-d H:i:s')
            ]);

        DB::commit();

        MessageTrait::sendToAdmins("ساختمان جدید فعال شد: " . $user->mobile);

        return response()->json([
            'status' => 'success',
            'ready' => !!$ready,
        ]);
    }

    ### auto-init
    public function auto_init(Request $request)
    {
        $user = authUser();

        DB::beginTransaction();

        # update initial balance
        DB::table('xxunit AS u')
            ->select('u.xname', 'u.xunit_id')
            ->where('u.xbuilding_id', $user->building_id)
            ->leftJoin('xxuser_unit AS uu', function ($q) {
                $q->on('u.xunit_id', 'uu.xunit_id');
                $q->where('xuser_unit_type_id', 1);
            })
            ->whereNull('uu.xuser_unit_id')
            ->get()
            ->each(function ($row) use ($user) {
                // insert user
                $newUser = new User;
                $newUser->id = User::randomId('users');
                $newUser->role_id = 2;
                $newUser->password = '';
                $newUser->mobile = '';
                $newUser->building_id = $user->building_id;
                $newUser->local_user_id = $newUser->id;
                $newUser->email = $newUser->id . '@' . $user->building_id;
                $newUser->name = 'مالک ' . $row->xname;
                $newUser->type = 'حقیقی';
                $newUser->admin = 0;
                $newUser->creator = 0;
                // save
                $newUser->save();

                // insert user_unit
                $payload = [
                    'xuser_id' => $newUser->id,
                    'xunit_id' => $row->xunit_id,
                    'xuser_unit_type_id' => 1,
                    'xuser_unit_status_id' => 1,
                    'xstart_date' => date('Y-m-d', strtotime('-366 days')),
                ];
                DB::table('xxuser_unit')
                    ->insert($payload);
            });

        DB::commit();

        return response()->json([
            'status' => 'success'
        ]);
    }

}
