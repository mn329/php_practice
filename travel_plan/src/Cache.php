<?php

namespace App;

/**
 * 外部 API の結果をファイルに保存して使い回す簡易キャッシュ（data/cache/）
 *
 * セッションに保存すると、外部 API を待っている間ずっとセッションがロックされ、
 * 同じ人の他のリクエスト（ページ表示や登録）まで待たされてしまうため、ファイルに保存する
 * ユーザーをまたいで共有されるので、地名・天気など個人情報を含まないデータだけを入れる
 */
class Cache
{
    private const DIR = __DIR__ . '/../data/cache';

    /**
     * キャッシュがあれば返し、無ければ $callback の結果を保存して返す
     * $callback が null を返したとき（取得失敗など）は保存しない
     */
    public static function remember(string $key, int $seconds, callable $callback): mixed
    {
        $file = self::DIR . '/' . md5($key) . '.json';
        if (is_file($file) && filemtime($file) + $seconds > time()) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data) && array_key_exists('value', $data)) {
                return $data['value'];
            }
        }

        $value = $callback();
        if ($value !== null) {
            if (!is_dir(self::DIR)) {
                mkdir(self::DIR, 0777, true);
            }
            // 書きかけのファイルを他のリクエストが読まないよう、別名で書いてから置き換える
            $tmp = $file . '.' . bin2hex(random_bytes(4));
            file_put_contents($tmp, json_encode(['value' => $value], JSON_UNESCAPED_UNICODE));
            rename($tmp, $file);
        }
        return $value;
    }
}
