<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\DesktopMigration;
use App\Models\DesktopVersion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Traits\Crypt;
use App\Traits\DB;
use App\Traits\Helper;

class CommonController extends Controller
{
    use Crypt;
    use DB;
    use Helper;

    ### uniqueId
    public function uniqueId(Request $request)
    {
        $json = [
            'uuid' => self::randomId(),
            'time' => date('Y-m-d H:i:s'),
        ];
        $json['sign'] = sha1($json['uuid'] . $json['time'] . env('APP_PKEY'));

        return response()->json($json, 200);
    }

    ### init
    public function init(Request $request)
    {
        $versionStatusMap = [
            -1 => "lower",
            0 => "equal",
            1 => "bigger",
        ];

        try {
            $this->checkSign($request, ['building_id']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 403);
        }
        // $data = file_get_contents('php://input');
        // Log::info(print_r([$data, $request->all(), $request->header()], 1));
        // return response()->json([$request->all(), $request->header(), $data], 200);

        $version = DesktopVersion::orderBy('id')
            ->get()
            ->last();
        $lastVersion = $version->last_version ?? '0.0.0';
        $minVersion = $version->minimum_version ?? '0.0.0';
        $architect = $request->windows_version == '32' ? '32' : '64';
        $downloadLink = 'https://github.com/sharjmaster/release/raw/master/Update' . $architect . '.zip';
        $downloadInfo = $this->curl_get_info($downloadLink);
        $downloadSize = $downloadInfo['content_length'];
        $localDownload = $this->curl_download($downloadInfo['location']);
        $downloadLink = /* $request->getSchemeAndHttpHost()  */ "http://" . $request->getHttpHost() . "/storage/{$localDownload}";

        $systemVer = $request->system_version;
        // just two parts of version
        $sysVer = implode('.', array_slice(explode('.', $request->system_version, 3), 0, 2));
        $dbVer = implode('.', array_slice(explode('.', $request->db_version, 3), 0, 2));
        // check db and front version in desktop app
        $dbStatus = $versionStatusMap[version_compare($sysVer, $dbVer)];
        if ($dbStatus == 'lower') {
            $upgrade = 'required';
        } else {
            $versionStatus = $versionStatusMap[version_compare($systemVer, $lastVersion)];

            $upgrade = 'uptodate';
            if ($versionStatus == 'lower') {
                if ($dbStatus == 'bigger' || version_compare($systemVer, $minVersion) == -1) {
                    $upgrade = 'required';
                } else {
                    $upgrade = 'exists';
                }
            }
        }
        $migration = [];
        // check migration if versoins are equal
        if ($upgrade == 'uptodate') {
            $lastMigrationId = $request->migrate_id;
            $migration = DesktopMigration::select("migrate_id", "title", "sql")
                ->where('migrate_id', '>', $lastMigrationId)
                ->get();
        }

        $json = [
            'status' => 'ok', // 'invalid' / 'suspend' /
            'expire' => '65',
            'migration' => $migration ?? [],
            'download_link' => $migration ? '' : $downloadLink,
            'download_size' => $migration ? '' : $downloadSize,
            'last_version' => $lastVersion,
            'upgrade' => $upgrade, // 'required' / 'exists' / 'uptodate'
            'time' => date('Y-m-d H:i:s'),
        ];
        $json['sign'] = sha1($json['last_version'] . $json['upgrade'] . $json['time'] . env('APP_KEY'));

        return response()->json($json, 200);
    }
}
