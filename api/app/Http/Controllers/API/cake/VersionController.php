<?php

namespace App\Http\Controllers\API\cake;

use App\Http\Controllers\Controller;
use App\Models\DesktopVersion;
use App\Traits\Crypt;
use App\Traits\Helper;
use Illuminate\Http\Request;
use Throwable;

class VersionController extends Controller
{
    use Crypt, Helper;

    public function lastVersion(Request $request)
    {
        try {
            $this->checkSign($request, ['last_version']);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 403);
        }
        // find last version
        $version = DesktopVersion::orderBy('id', 'DESC')
            ->first();
        // compair
        if (version_compare($version->last_version ?? '0.0.0', $request->last_version) >= 0) {
            // return response()->json(['error' => 'Invalid version number!'], 403);
        }

        $payload['minimum_version'] = $request->minimum_version ?? $version->minimum_version ?? '0.0.0';
        $payload['last_version'] = $request->last_version;
        $res = DesktopVersion::create($payload);

        return response()->json($res, 200);
    }
}
