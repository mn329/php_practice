<?php

// 入力チェック（バリデーション）のエラーメッセージ（このアプリで使うルールだけ）
return [
    'after_or_equal' => ':attribute は :date 以降の日付にしてください。',
    'array'          => ':attribute の形式が正しくありません。',
    'between'        => [
        'numeric' => ':attribute は :min〜:max の範囲で指定してください。',
    ],
    'date_format'    => ':attribute の形式が正しくありません。',
    'email'          => 'メールアドレスの形式が正しくありません。',
    'image'          => ':attribute には画像ファイルを指定してください。',
    'in'             => ':attribute の値が正しくありません。',
    'integer'        => ':attribute は整数で入力してください。',
    'max'            => [
        'file'    => ':attribute は :max KB 以下のファイルにしてください。',
        'numeric' => ':attribute は :max 以下で入力してください。',
        'string'  => ':attribute は :max 文字以内で入力してください。',
    ],
    'mimes'          => ':attribute は :values 形式のファイルにしてください。',
    'min'            => [
        'numeric' => ':attribute は :min 以上で入力してください。',
        'string'  => ':attribute は :min 文字以上で入力してください。',
    ],
    'numeric'        => ':attribute は数値で指定してください。',
    'regex'          => ':attribute の形式が正しくありません。',
    'required'       => ':attribute を入力してください。',
    'string'         => ':attribute は文字列で入力してください。',
    'unique'         => 'この :attribute は既に登録されています。',
    'uploaded'       => ':attribute のアップロードに失敗しました（ファイルサイズは 2MB までです）。',

    // 項目名（:attribute の部分）
    'attributes' => [
        'name'        => 'ニックネーム',
        'email'       => 'メールアドレス',
        'password'    => 'パスワード',
        'title'       => 'タイトル',
        'destination' => '行き先',
        'start_date'  => '出発日',
        'end_date'    => '帰着日',
        'budget'      => '予算',
        'memo'        => 'メモ',
        'cover'       => '表紙画像',
        'lat'         => '緯度',
        'lng'         => '経度',
        'country'     => '国コード',
        'day'         => '日',
        'time'        => '時刻',
        'place'       => '場所・やること',
        'cost'        => '費用',
        'label'       => '持ち物',
        'q'           => 'キーワード',
    ],
];
