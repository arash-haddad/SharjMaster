<?php

namespace App\Http\Controllers\API\cake;

use App\Http\Controllers\Controller;
use App\Models\DesktopMigration;
use App\Traits\Crypt;
use App\Traits\Helper;
use Illuminate\Http\Request;
use Throwable;

class MigrationController extends Controller
{
    use Crypt, Helper;
    
    public function store(Request $request) 
    {
        try {
            $this->checkSign($request, []); 
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }
        $file = $request->file('csv');
        $res = [];
        if ($file && $file->isValid()) {
            $fname = 'credit' . date('_Ymd_His_') . rand(1000, 9999) . '.csv';
            $file->storeAs('temp', $fname, 'local');
            $sheet = $this->processCSV($fname);
            $res = $this->saveMigrationTable($sheet);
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
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            // create check array for each row 
            $last = count($row) - 1;
            $check = [];
            $keys = [];
            foreach ($row as $colNum => $col) {
                //if ($colNum != $last) {
                    $keys[] = 'col_' . $colNum;
                    $check['col_' . $colNum] = $col;
                //} else {
                //    $check['sign'] = $col;
                //}
            }
            // test data and sign
            // try {
            //     $this->checkSign($check, $keys, false);
            // } catch (Throwable $e) {
            //     abort($e->getCode(), $e->getMessage());
            // }
        }
        return $sheet;
    }

    protected function saveMigrationTable($sheet) 
    {
        $res = [];
        // dd($sheet);
        $buildingUser = [];
        foreach ($sheet as $key => $row) {
            if (empty($row[0]) || empty((int)$row[0])) {
                continue;
            }
            $payload = [
                'migrate_id' => $row[0],
                'title' => $row[1],
                'status' => $row[2],
                'runat' => $row[3],
                'batch' => $row[4],
                'system_version' => $row[5],
                'sql' => $row[6],
            ];
            //dd($payload);
            try {
                DesktopMigration::updateOrCreate([
                    'migrate_id' => $payload['migrate_id'],
                ], $payload);
            } catch (\Exception $e) {
                $res[ $payload['migrate_id'] ] = $e->getMessage();
            }
        }

        return [$res];
    }

}
