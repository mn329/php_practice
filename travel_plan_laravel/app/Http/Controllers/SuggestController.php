<?php

namespace App\Http\Controllers;

use App\Services\NearbySpots;
use App\Services\PlaceSuggester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * JavaScript から呼び出す JSON API
 * 外部 API を直接呼ばずにサーバー経由にすることで、結果をキャッシュできる
 */
class SuggestController extends Controller
{
    /**
     * 入力候補（GET：?type=city|spot&q=キーワード&lat=&lng=&source=wiki|osm）
     * source=wiki のときは Wikipedia から有名な観光地だけを返す（JavaScript 側で Photon の結果と合わせて表示）
     */
    public function suggest(Request $request, PlaceSuggester $suggester)
    {
        $data = $request->validate([
            'type'   => ['nullable', 'in:city,spot'],
            'q'      => ['required', 'string', 'max:50'],
            'lat'    => ['nullable', 'numeric', 'between:-90,90'],
            'lng'    => ['nullable', 'numeric', 'between:-180,180'],
            'source' => ['nullable', 'in:wiki,osm'],
        ]);
        $type   = $data['type'] ?? 'city';
        $source = $type === 'spot' && ($data['source'] ?? '') === 'wiki' ? 'wiki' : 'osm';
        $query  = trim($data['q']);
        $lat    = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng    = isset($data['lng']) ? (float) $data['lng'] : null;

        // 同じキーワードは 1 日キャッシュ（通信に失敗して null のときは保存されない）
        $results = Cache::remember("suggest|{$type}|{$source}|{$query}|{$lat}|{$lng}", 86400, fn () => match (true) {
            $source === 'wiki' => $suggester->wikiSpots($query, $lat, $lng),
            $type === 'spot'   => $suggester->spots($query, $lat, $lng),
            default            => $suggester->cities($query),
        });

        return response()->json($results ?? []);
    }

    /**
     * 周辺のおすすめスポット（GET：?lat=緯度&lng=経度）
     */
    public function spots(Request $request, NearbySpots $nearby)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        // 少し地図を動かしただけで API を呼び直さないよう、約 100m 単位に丸めてキャッシュを使い回す
        $spots = $nearby->search(round((float) $data['lat'], 3), round((float) $data['lng'], 3));

        return response()->json(array_map(fn ($s) => [
            'name'        => $s['name'],
            'description' => $s['description'],
            'category'    => $s['category'],
            'lat'         => $s['lat'],
            'lng'         => $s['lng'],
            'thumbnail'   => $s['thumbnail'],
            'url'         => $s['url'],
        ], $spots));
    }
}
