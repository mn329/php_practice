<?php
// 入力候補を JSON で返す（GET：?type=city|spot&q=キーワード&lat=&lng=&source=wiki）
// source=wiki のときは Wikipedia から有名な観光地だけを返す（JavaScript 側で Photon の結果と合わせて表示）
// JavaScript から呼び出す。外部 API を直接呼ばずにサーバー経由にすることで、結果をキャッシュできる
require __DIR__ . '/../src/bootstrap.php';

use App\Cache;
use App\PlaceSuggester;

header('Content-Type: application/json; charset=UTF-8');

if (current_user() === null) {
    http_response_code(403);
    exit('[]');
}

$type  = ($_GET['type'] ?? '') === 'spot' ? 'spot' : 'city';
$source = $type === 'spot' && ($_GET['source'] ?? '') === 'wiki' ? 'wiki' : 'osm';
$query = input($_GET, 'q');
$lat   = is_numeric($_GET['lat'] ?? null) ? (float) $_GET['lat'] : null;
$lng   = is_numeric($_GET['lng'] ?? null) ? (float) $_GET['lng'] : null;

// セッションはもう使わないので閉じる（外部 API を待つ間、他のページ表示を止めないため）
session_write_close();

if ($query === '' || mb_strlen($query) > 50) {
    exit('[]');
}

// 同じキーワードは 1 日キャッシュ（通信に失敗したときは保存しない）
$data = Cache::remember("suggest|{$type}|{$source}|{$query}|{$lat}|{$lng}", 86400, function () use ($type, $source, $query, $lat, $lng) {
    $suggester = new PlaceSuggester();
    return match (true) {
        $source === 'wiki' => $suggester->wikiSpots($query, $lat, $lng),
        $type === 'spot'   => $suggester->spots($query, $lat, $lng),
        default            => $suggester->cities($query),
    };
});

echo json_encode($data ?? [], JSON_UNESCAPED_UNICODE);
