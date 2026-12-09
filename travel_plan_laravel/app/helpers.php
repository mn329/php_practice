<?php
// 画面表示で共通して使う関数（composer.json の autoload.files で読み込み）

use Illuminate\Support\Carbon;

/**
 * CSS・JS の URL に更新日時を付ける（ファイルを書き換えたときにブラウザのキャッシュを使わせない）
 */
function versioned_asset(string $path): string
{
    $file = public_path($path);
    return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/**
 * 金額表示
 */
function yen(int $amount): string
{
    return '¥' . number_format($amount);
}

/**
 * 日付を「12月20日(日)」の形式で
 */
function jp_date(Carbon|string $date): string
{
    return Carbon::parse($date)->locale('ja')->isoFormat('M月D日(ddd)');
}
