<?php

namespace App\Traits;

use Exception;
use Illuminate\Support\Facades\Storage;

use function PHPUnit\Framework\matches;

trait Helper
{
    protected $defaultMessage = [
        500 => 'خطایی رخ داده است.',
        400 => 'داده ارسالی نامعتبر است.',
        401 => 'شما به این صفحه دسترسی ندارید.',
        404 => 'صفحه مورد نظر یافت نشد.',
        405 => 'دسترسی غیرمجاز.',
    ];

    public function abort(int $code, string $message = null, array $data = [])
    {
        return response()->json([
            'status' => 'error',
            'message' => $message ?? $this->defaultMessage[$code] ?? 'خطایی رخ داده است.',
            'data' => $data
        ], $code);
    }

    public function curl_get_info(string $url): array
    {
        // Assume failure.
        $result = -1;

        $curl = curl_init( $url );

        // Issue a HEAD request and follow any redirects.
        curl_setopt( $curl, CURLOPT_NOBODY, true );
        curl_setopt( $curl, CURLOPT_HEADER, true );
        curl_setopt( $curl, CURLOPT_RETURNTRANSFER, true );
        curl_setopt( $curl, CURLOPT_FOLLOWLOCATION, true );
        curl_setopt( $curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/104.0.0.0 Safari/537.36' );

        $data = curl_exec( $curl );
        curl_close( $curl );

        if( $data ) {
            $content_length = "unknown";
            $status = "unknown";

            if( preg_match( "/^HTTP\/1\.[01] (\d\d\d)/", $data, $matches ) ) {
                $status = (int)$matches[1];
            }

            if( preg_match_all( "/Content-Length: (\d+)/i", $data, $matches ) ) {
                $content_length = (int)max($matches[1]);
            }

            if( preg_match_all( "/etag: \"([0-9a-f]+)\"/i", $data, $matches ) ) {
                $etag = array_pop($matches[1]);
            }

            if( preg_match_all( "/Location: ([^\s]+)/i", $data, $matches ) ) {
                $location = array_pop($matches[1]);
            }

            // http://en.wikipedia.org/wiki/List_of_HTTP_status_codes
            if( $status == 200 || ($status > 300 && $status <= 308) ) {
                $result = $content_length;
            }
        }

        return [
            'status' => $status ?? null,
            'content_length' => $content_length ?? null,
            'etag' => $etag ?? null,
            'location' => $location ?? $url,
            'result' => $result ?? null,
        ];
    }

    public function curl_download(string $url, $etag = null): string
    {
        if (empty($etag)) {
            $etag = $this->curl_get_info($url)['etag'] ?? null;
            if (!$etag) throw new Exception("Invalid URL!");
        }

        $fileName = $etag;
        if (preg_match('#/([^/\?]+)$#', $url, $matches)) {
            $fileName = $matches[1];
        }
        $localPath = "download_cache/{$etag}/{$fileName}";

        if (Storage::disk('public')->exists($localPath)) {
            return $localPath;
        }

        $curl = curl_init( $url );

        curl_setopt( $curl, CURLOPT_RETURNTRANSFER, true );
        curl_setopt( $curl, CURLOPT_FOLLOWLOCATION, true );
        curl_setopt( $curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/104.0.0.0 Safari/537.36' );

        $data = curl_exec( $curl );
        $errorNo = curl_errno( $curl );
        curl_close( $curl );

        if( !$data || $errorNo != 0) {
            throw new Exception("Cannot fetch data!");            
        }

        Storage::disk('public')->put($localPath, $data);

        return $localPath;
    }
}
