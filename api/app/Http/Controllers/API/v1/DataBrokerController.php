<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\AccountDetail;
use App\Models\AccountSummary;
use App\Models\Building;
use App\Models\Credit;
use App\Models\Expense;
use App\Models\Garbage;
use App\Models\User;
use App\Traits\Crypt;
use App\Traits\Message;
use Str;
use Throwable;

class DataBrokerController extends Controller
{
    use Message, Crypt;

    public function account(Request $request)
    {
        $type = Str::lower($request->type) == 'detail' ? 'detail' : 'summary';
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = $type . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            //return response()->json("LINE: " . __LINE__, 200);
            $sheet = $this->processCSV($fname);
            $res = $this->saveAccountTable($sheet, $type);
        } else {
            return response()->json("invalid file", 500);
        }
        return response()->json($res, 200);
    }

    public function credit(Request $request)
    {
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'credit' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->saveCreditTable($sheet);
        } else {
            return response()->json("invalid file", 500);
        }
        return response()->json($res, 200);
    }

    public function config(Request $request)
    {
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'config' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->saveConfigTable($sheet);
        } else {
            return response()->json("invalid file", 500);
        }
        return response()->json($res, 200);
    }

    public function expense(Request $request)
    {
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'expense' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->saveExpenseTable($sheet);
        } else {
            return response()->json("invalid file", 500);
        }
        return response()->json($res, 200);
    }

    public function user(Request $request)
    {
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'user' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->saveUserTable($sheet);
        } else {
            return response()->json(["invalid file"], 500);
        }
        return response()->json($res, 200);
    }

    public function delete(Request $request)
    {
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'delete' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->applyDeleteRecords($sheet);
        } else {
            return response()->json("invalid file", 500);
        }
        return response()->json($res, 200);
    }

    protected function processCSV($fname)
    {
        $csv = storage_path('app/temp/' . $fname);
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
        $reader->setInputEncoding(\PhpOffice\PhpSpreadsheet\Reader\Csv::GUESS_ENCODING);
        $reader->setFallbackEncoding('UTF-8');
        //$reader->setInputEncoding('UTF-8');
        $reader->setDelimiter("\t");
        $reader->setEnclosure('"');
        $reader->setSheetIndex(0);
        $spreadsheet = $reader->load($csv);
        $worksheet = $spreadsheet->setActiveSheetIndex(0);
        $sheet = $worksheet->toArray();
        unlink($csv);
        // test sight for every row
        foreach ($sheet as $rowNum => $row) {
            if ($rowNum == 0) {
                foreach ($row as $colNum => $col) {
                    if ($col == "xsecurity_code") {
                        $securityIndex = $colNum;
                        break;
                    }
                }
                continue;
            }
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            // create check array for each row
            $last = count($row) - 1;
            $check = [];
            $keys = [];
            foreach ($row as $colNum => $col) {
                if ($colNum != $securityIndex) {
                    $keys[] = 'col_' . $colNum;
                    $check['col_' . $colNum] = $col;
                } else {
                    $check['sign'] = $col;
                }
            }
            // test data and sign
            try {
                $this->checkSign($check, $keys, false);
            } catch (Throwable $e) {
                abort(500, $e->getCode() . ': ' . $e->getMessage());
            }
        }
        return $sheet;
    }

    protected function saveAccountTable($sheet, $type)
    {
        $res = [];
        $model =  $type == 'detail' ? AccountDetail::class : AccountSummary::class;
        //dd($sheet);
        $buildingUser = [];
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $delta = $type == 'detail' ? 0 : 1;
            $payload = [
                'user_id' => $row[3],
                'building_id' => $row[1],
                'dispatch_id' => $row[0],
                'unit_id' => $row[4],
                'block_id' => $row[5],
                'floor_id' => $row[6],
                'debt_category_id' => $row[7],
                'debt_category_code' => $row[23 + $delta] ?? null,
                'cycle_id' => $row[8],
                'index' => $row[2],
                'debt_day' => $row[11 + $delta],
                'full_name' => $row[12 + $delta],
                'unit_name' => $row[13 + $delta],
                'block_name' => $row[14 + $delta],
                'floor_name' => $row[15 + $delta],
                'debt_category_name' => $row[16 + $delta],
                'cycle_name' => $row[17 + $delta],
                'debt_start' => date('Y-m-d H:i:s', strtotime($row[18 + $delta])),
                'debt_end' => date('Y-m-d H:i:s', strtotime($row[19 + $delta])),
                'create_date' => date('Y-m-d H:i:s', strtotime($row[20 + $delta])),
            ];

            if ($type == 'detail') {
                $payload['debtor'] = $row[9] ?? 0;
                $payload['creditor'] = $row[10] ?? 0;
                // store for calcBalance
                $buildingUser[ $payload['building_id'] ][ $payload['user_id'] ] = true;
            } else {
                $payload['debt'] = $row[9] ?? 0;
                $payload['paid'] = $row[10] ?? 0;
                $payload['remain'] = $row[11] ?? 0;
                $payload['user_unit_debt_id'] = $row[22 + $delta] ?? null;
            }
            // die(json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
            try {
                $model::updateOrCreate([
                    'building_id' => $payload['building_id'],
                    'index' => $payload['index'],
                ], $payload);
            } catch (\Exception $e) {
                $res[ $payload['index'] ] = $e->getMessage();
            }
        }

        $notif = [];
        if ($type == 'detail') {
            $this->calcBalance($buildingUser);
        }
        // send notifications
        $this->bulkNotification($buildingUser);

        return [$res, $notif ?? null, $buildingUser];
    }

    protected function calcBalance($buildingUser)
    {
        foreach ($buildingUser as $buildingId => $userList) {
            foreach ($userList as $userId => $v) {
                $balance = 0;
                AccountDetail::where('building_id', $buildingId)
                    ->where('user_id', $userId)
                    ->orderBy('create_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($item) use (&$balance) {
                        $balance += $item->creditor - $item->debtor;
                        if ($item->balance === $balance) {
                            return;
                        }
                        $item->balance = $balance;
                        $item->save();
                    });
            }
        }
    }

    protected function saveCreditTable($sheet)
    {
        $res = [];
        $buildingUser = [];
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $payload = [
                'building_id' => $row[0],
                'user_id' => $row[1],
                'credit' => $row[2],
            ];
            //dd($payload);
            try {
                Credit::updateOrCreate([
                    'building_id' => $payload['building_id'],
                    'local_user_id' => $payload['user_id'],
                ], $payload);
                $buildingUser[ $payload['building_id'] ][ $payload['user_id'] ] = true;
                //$res[ $payload['building_id'] ][ $payload['user_id'] ] = "ok";
            } catch (\Exception $e) {
                $res[ $payload['building_id'] ][ $payload['user_id'] ] = $e->getMessage();
            }
        }

        $notif = [];
        // send notifications
        $this->bulkNotification($buildingUser);

        return [$res, $notif ?? null, $buildingUser];
    }

    protected function saveConfigTable($sheet)
    {
        $res = [];
        //dd($sheet);
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $buildingId = $row[0];
            $payload = [
                'locale' => $row[1],
                'currency' => $row[2],
                'show_expense' => $row[3],
                'show_expense_detail' => $row[4],
                'show_charts' => $row[5],
                'report_start_date' => date('Y-m-d H:i:s', strtotime($row[6])),
            ];
            //dd($payload);
            try {
                $uc = Building::where('id', $buildingId)
                    ->update($payload);
                $res[ $buildingId ] = $uc;
            } catch (\Exception $e) {
                $res[ $buildingId ] = $e->getMessage();
            }
        }

        return [$res];
    }

    protected function saveExpenseTable($sheet)
    {
        $res = [];
        //dd($sheet);
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $buildingId = $row[0];
            $payload = [
                'building_id' => $row[0],
                'local_expense_id' => $row[2],
                'fund_id' => $row[1],
                'expense_category_id' => $row[3],
                'debt_category_id' => $row[4],
                'expense_name' => $row[13],
                'expense_fee' => $row[5],
                'fund_fee' => $row[6],
                'expense_date' => date('Y-m-d H:i:s', strtotime($row[7])),
                'fund_date' => date('Y-m-d H:i:s', strtotime($row[8])),
                'fund_name' => $row[9],
                'expense_category_name' => $row[10],
                'debt_category_name' => $row[11],
            ];
            try {
                $uc = Expense::upsert($payload, [
                    'building_id', 'local_expense_id', 'fund_id'
                ]);
                $res[ $buildingId ] = $uc;
            } catch (\Exception $e) {
                $res[ $buildingId ] = $e->getMessage();
            }
        }

        return [$res];
    }

    protected function saveUserTable($sheet)
    {
        $res = [];
        //dd($sheet);
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $buildingId = $row[0];
            $userId = $row[1];
            $payload = [
                'role_id' => 2,
                'building_id' => $row[0],
                'local_user_id' => $row[1],
                'name' => $row[2],
                'type' => $row[3],
                'address' => $row[4],
                'mobile' => $row[5],
                'phone' => $row[6],
                'admin' => $row[7],
                'creator' => $row[8],
                //'nick_name' => $row[9],
                'email' => $row[1] . '@' . $row[0],
            ];
            try {
                $uc = User::upsert($payload, [
                    'building_id', 'local_user_id'
                ]);
                $res[ $buildingId ][ $userId ] = $uc;
            } catch (\Exception $e) {
                $res[ $buildingId ][ $userId ] = $e->getMessage();
            }
        }

        return [$res];
    }

    protected function applyDeleteRecords($sheet)
    {
        $tableList = [
            'detail' => [AccountDetail::class, 'index'],
            'summary' => [AccountSummary::class, 'index'],
            'credit' => [Credit::class, 'local_user_id'],
            'expense' => [Expense::class, 'local_expense_id'],
            'user' => [User::class, 'local_user_id'],
        ];
        $res = [];
        //dd($sheet);
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $buildingId = $row[0];
            $payload = [
                'building_id' => $row[0],
                'local_index' => $row[1],
                'table' => $row[2],
            ];

            if (empty($tableList[ $payload['table'] ])) {
                continue;
            }
            $class = $tableList[ $payload['table'] ][0];
            $index = $tableList[ $payload['table'] ][1];
            try {
                $uc = $class::where($index, $payload['local_index'])
                    ->where('building_id', $payload['building_id']);
                $data = $uc->first()->toArray();
                if (!$data) {
                    $res[ $buildingId ][ $index ] = 'Record not found';
                    continue;
                }
                // save to garbage
                $payload['data'] = $data;
                $test = Garbage::create($payload);
                if (!$test) {
                    $res[ $buildingId ][ $index ] = 'Failed to create garbage';
                    continue;
                }
                //dd($uc);
                // delete record
                $uc->delete();

            } catch (\Exception $e) {
                $res[ $buildingId ][ $index ] = $e->getMessage();
            }
        }

        return [$res];
    }

    protected function bulkNotification($buildingUser)
    {
        foreach ($buildingUser ?? [] as $buildingId => $users) {
            $users = array_keys($users);
            User::select('firebase_token', 'building_id', 'buildings.name AS building_name'/* , 'locale' */)
                ->where('building_id', $buildingId)
                ->whereIn('local_user_id', $users)
                ->whereNotNull('firebase_token')
                ->leftJoin('buildings', 'buildings.id', '=', 'users.building_id')
                ->get()
                ->map(function ($user) use (&$notif) {
                    //todo: translate message based on user locale
                    $notif[] = $this->sendNotification($user->firebase_token, "شارژمستر", "صورتحساب شما در ساختمان {$user->building_name} به روز شده است.", [
                        'building_id' => $user->building_id,
                    ]);
                    usleep(10000);
                });
        }
    }
}
