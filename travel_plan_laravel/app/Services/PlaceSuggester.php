<?php

namespace App\Services;

/**
 * 入力中の地名の候補を返す
 *   - Photon（OpenStreetMap のデータを使った無料の検索 API）: 市区町村・店・駅など
 *   - Wikipedia 日本語版の検索 API: 有名な観光地（部分一致に強く、応答も速い）
 * ※ Nominatim は利用規約で入力補完への利用が禁止されているため、補完には Photon を使う
 * ※ Photon は「スカイツリー」で「東京スカイツリー」が出ないなど日本語の部分一致に弱いため、観光地は Wikipedia でも探す
 */
class PlaceSuggester
{
    private const URL = 'https://photon.komoot.io/api/';
    private const WIKI_URL = 'https://ja.wikipedia.org/w/api.php';

    // Wikipedia で探す範囲（行き先からの距離 km）
    private const WIKI_RADIUS = 30;

    // 候補から除く種類（バス停・駐車場など）
    // Photon は混雑時に 5 秒以上かかることがあるので長めに待つ
    private const TIMEOUT = 10;

    private const EXCLUDE = ['bus_stop', 'stop', 'parking', 'platform', 'stop_position', 'parking_entrance', 'toilets', 'traffic_signals'];

    /**
     * 行き先（市区町村・都道府県など）の候補
     * 小さな地名（「金沢」という字など）を含めると「金沢市」より先に出てしまうため、
     * まず市区町村・郡・都道府県だけで探し、見つからないときだけ小さな地名も含める
     * 通信に失敗したときは null
     */
    public function cities(string $query): ?array
    {
        // layer を複数指定するため、http_build_query ではなく文字列で組み立てる
        $base = self::URL . '?' . http_build_query(['q' => $query, 'limit' => 8])
            . '&layer=city&layer=county&layer=state&layer=district';
        $results = $this->fetch($base);
        return $results === [] ? $this->fetch($base . '&layer=locality') : $results;
    }

    /**
     * 観光地・店などの候補（行き先の近くを優先）。通信に失敗したときは null
     */
    public function spots(string $query, ?float $lat, ?float $lng): ?array
    {
        $params = ['q' => $query, 'limit' => 10];
        if ($lat !== null && $lng !== null) {
            $params += ['lat' => $lat, 'lon' => $lng, 'zoom' => 14, 'location_bias_scale' => 0.1];
        }
        return $this->fetch(self::URL . '?' . http_build_query($params));
    }

    /**
     * 有名な観光地の候補（Wikipedia の記事名から探す）。通信に失敗したときは null
     * 行き先の座標があれば、その周辺の記事だけに絞る
     */
    public function wikiSpots(string $query, ?float $lat, ?float $lng): ?array
    {
        // 記事名に含まれるか（intitle:）で探す。CirrusSearch の記号は無視させる
        $search = 'intitle:' . preg_replace('/["\\:]/u', ' ', $query);
        if ($lat !== null && $lng !== null) {
            $search .= ' nearcoord:' . self::WIKI_RADIUS . "km,{$lat},{$lng}";
        }
        $json = ExternalApi::getJson(self::WIKI_URL . '?' . http_build_query([
            'action'        => 'query',
            'format'        => 'json',
            'formatversion' => 2,
            'generator'     => 'search',
            'gsrsearch'     => $search,
            'gsrlimit'      => 8,
            'prop'          => 'coordinates|description',
        ]));
        if ($json === null || isset($json['error'])) {
            return null;
        }

        // 検索結果の順位（index）どおりに並べる
        $pages = $json['query']['pages'] ?? [];
        usort($pages, fn($a, $b) => $a['index'] <=> $b['index']);

        $results = [];
        foreach ($pages as $page) {
            if (!isset($page['coordinates'][0])) {
                continue; // 場所の無い記事（人物・会社など）は除く
            }
            $results[] = [
                // 「東本願寺 (台東区)」→「東本願寺」
                'name'    => preg_replace('/\s*\(.*\)$/u', '', $page['title']),
                'sub'     => mb_strimwidth($page['description'] ?? '', 0, 40, '…'),
                'lat'     => $page['coordinates'][0]['lat'],
                'lng'     => $page['coordinates'][0]['lon'],
                'country' => '',
                'approx'  => false,
            ];
        }
        return array_slice($results, 0, 5);
    }

    private function fetch(string $url): ?array
    {
        $json = ExternalApi::getJson($url, self::TIMEOUT);
        if (!isset($json['features'])) {
            return null;
        }
        $results = [];
        foreach ($json['features'] as $feature) {
            $p = $feature['properties'];
            if (empty($p['name']) || in_array($p['osm_value'] ?? '', self::EXCLUDE, true)) {
                continue;
            }
            // 「京都市 京都府」のように補足情報を付ける
            $sub = implode(' ', array_unique(array_filter([
                $p['city'] ?? $p['county'] ?? '',
                $p['state'] ?? '',
                ($p['countrycode'] ?? 'JP') !== 'JP' ? ($p['country'] ?? '') : '',
            ], fn($v) => $v !== '' && $v !== $p['name'])));

            $key = $p['name'] . '|' . $sub;
            if (isset($results[$key])) {
                continue; // 同じ名前・地域の重複を除く
            }
            $results[$key] = [
                'name' => $p['name'],
                'sub'  => $sub,
                'lat'  => $feature['geometry']['coordinates'][1],
                'lng'  => $feature['geometry']['coordinates'][0],
                'country' => $p['countrycode'] ?? '',
                // 都道府県・州は座標が広い範囲の中心になるので「おおよその位置」として扱う
                'approx' => ($p['type'] ?? '') === 'state' || Geocoder::isPrefecture($p['name']),
            ];
        }
        return array_slice(array_values($results), 0, 6);
    }
}
