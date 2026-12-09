<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * 外部 API から JSON を取得する（Laravel の HTTP クライアントを使用）
 */
class ExternalApi
{
    /**
     * 取得して配列で返す（通信失敗・JSON でない場合は null）
     */
    public static function getJson(string $url, int $timeout = 5): ?array
    {
        try {
            $response = Http::withHeaders([
                // Nominatim の利用規約でアプリを識別できる User-Agent が必須
                'User-Agent'      => 'TabiPlan-student-app/1.0',
                'Accept-Language' => 'ja',
            ])->timeout($timeout)->get($url);
        } catch (ConnectionException) {
            return null;
        }
        $data = $response->json();
        return is_array($data) ? $data : null;
    }
}
