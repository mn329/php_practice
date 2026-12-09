# TabiPlan（Laravel 版）

素の PHP で作った旅行計画アプリ「TabiPlan」（`travel_plan/`）を、PHP フレームワーク **Laravel 13** で作り直したものです。
画面・機能は同じで、日程・予算・持ち物・現地の天気・地図を、ひとつのプランにまとめて管理できます。

## 主な機能

- ユーザー登録・ログイン・ログアウト
- 旅行プランの作成・編集・削除（表紙画像のアップロード付き）
- プラン一覧のキーワード検索・ページ切り替え
- 日程（何日目・時刻・場所・費用・メモ）の追加・削除
  - ドラッグ＆ドロップで並び替え、「最短ルート順」で移動距離が短くなる順に自動で並び替え
  - 入力中に地名・観光地の候補を表示（「スカイツリー」→「東京スカイツリー」など）
- 地図（日程のピン・ルート、周辺のおすすめスポットを地図上に表示して日程に追加）
- 予算の集計（費用の合計・残り・オーバー表示）
- 現地の 16 日間の天気予報
- 持ち物チェックリスト（天気・日数・日程からおすすめの持ち物を提案）

## 動作環境

- PHP 8.3 以上（pdo_sqlite が有効なこと）
- Composer
- npm（Node.js）は**不要**です（CSS・JavaScript はビルドせずにそのまま使用）

## セットアップ

```bash
cd travel_plan_laravel
composer install                       # vendor/ を作成
cp .env.example .env                   # 設定ファイルを作成（.env は提出物に含めていません）
php artisan key:generate               # .env に暗号化キー（APP_KEY）を書き込む
touch database/database.sqlite         # SQLite のデータベースファイルを作成
php artisan migrate                    # テーブルを作成
PHP_CLI_SERVER_WORKERS=4 php artisan serve
```

ブラウザで http://localhost:8000 を開き、「新規登録」からアカウントを作成してください。
（`composer run setup` でも、`.env` の作成からテーブル作成までをまとめて実行できます）

MAMP の場合は `htdocs` 配下に置き、上の `serve` 以外の手順を行ってから
`http://localhost:8888/（配置したパス）/travel_plan_laravel/` にアクセスします。
（MAMP は初期設定で Apache の `mod_rewrite` が無効なので、自動で `public/index.php/` 付きの URL に移動します。
`mod_rewrite` を有効にしている場合は `…/travel_plan_laravel/public/` でも開けます）

### データベースについて

- SQLite（`database/database.sqlite`）を使用します。パスワードなどの設定は不要です。
- テーブルは `database/migrations/` のマイグレーションで作成します。
- テーブル作成用の SQL は `database/schema/sqlite-schema.sql` にもあります（`php artisan schema:dump` で出力）。

### テスト

```bash
php artisan test
```

登録・ログイン・検索・作成・入力チェック・他人のプランへのアクセス・並び替え・二重登録防止などを 14 件のテストで確認しています。
外部 API は `Http::fake()` で偽の応答にしているので、ネットに接続せずに実行できます。

## ファイル構成（主なもの）

```
travel_plan_laravel/
├── app/
│   ├── Http/Controllers/
│   │   ├── HomeController.php       トップ・プラン一覧（検索・ページ切り替え）
│   │   ├── AuthController.php       登録・ログイン・ログアウト
│   │   ├── PlanController.php       プランの作成・表示・編集・削除
│   │   ├── ItemController.php       日程の追加・削除・並び替え・最短ルート順
│   │   ├── ChecklistController.php  持ち物
│   │   └── SuggestController.php    入力候補・周辺スポット（JSON）
│   ├── Models/                      User / Plan / Item / ChecklistItem（Eloquent）
│   ├── Services/                    外部 API や計算のクラス（素の PHP 版から移植）
│   │   ├── Weather.php              天気予報（Open-Meteo）
│   │   ├── Geocoder.php             行き先の緯度経度（Open-Meteo / Nominatim）
│   │   ├── PlaceLocator.php         観光地の緯度経度（Nominatim）
│   │   ├── PlaceSuggester.php       入力候補（Photon / Wikipedia）
│   │   ├── NearbySpots.php          周辺のおすすめスポット（Wikipedia）
│   │   ├── RouteOptimizer.php       最短ルート（最近傍法 + 2-opt 法）
│   │   └── PackingAdvisor.php       持ち物のおすすめ
│   ├── Providers/AppServiceProvider.php  URL の {plan} を自分のプランだけにする設定
│   └── helpers.php                  表示用の関数（金額・日付）
├── database/
│   ├── migrations/                  テーブル定義
│   └── schema/sqlite-schema.sql     テーブル作成用 SQL
├── lang/ja/validation.php           入力エラーの日本語メッセージ
├── public/
│   ├── css/style.css  js/*.js       見た目と JavaScript
│   └── uploads/                     表紙画像の保存先
├── resources/views/
│   ├── layouts/app.blade.php        共通レイアウト
│   ├── header.blade.php             共通ヘッダー（@include で読み込み）
│   ├── footer.blade.php             共通フッター（@include で読み込み）
│   ├── home.blade.php  auth/  plans/
├── routes/web.php                   URL と処理の対応（ルーティング）
└── tests/Feature/TravelPlanTest.php テスト
```

## 課題の要件との対応

素の PHP 版と同じことを、Laravel の機能で書いています。

### 必須

| 要件 | 対応箇所 |
|---|---|
| 01 PHP で動作する | `php artisan serve`（内部で PHP 組み込みサーバを使用）または MAMP |
| 02 2 つ以上の .php ファイル | コントローラー・モデル・Blade テンプレート（`.blade.php`）など。ページ間はリンクとフォームで移動 |
| 03 GET の利用 | プラン一覧の検索 `/?q=京都&page=2`（`$request->query('q')`）、プランの表示 `/plans/3`、入力候補 `/suggest?q=...` |
| 04 POST の利用 | 登録・ログイン・プランや日程の作成（フォーム送信を `$request->validate()` で受け取る） |
| 05 共通部品の読み込み | `header.blade.php` / `footer.blade.php` をレイアウトから `@include` で読み込み、各ページは `@extends` で共通レイアウトを使用 |

### 加点

| 要件 | 対応箇所 |
|---|---|
| 06 セッション | ログイン状態（`Auth`）、フラッシュメッセージ（`->with()`）、入力値の保持（`old()`）をセッションで管理 |
| 07 データの永続化 | SQLite + Eloquent（内部で PDO のプリペアドステートメントを使用）で users / plans / items / checklist_items の CRUD |
| 08 関数・クラス | コントローラー・モデル・`app/Services` のクラス、`app/helpers.php` の関数 |
| 09 PRG パターン | POST・PUT・DELETE の処理後は必ず `redirect()`。入力エラーも自動でリダイレクトしてエラーを表示 |
| 10 ファイルアップロード | 表紙画像。`image` / `mimes:jpg,jpeg,png,gif,webp` / `max:2048` で中身・拡張子・サイズをチェックし、ランダムなファイル名で保存 |
| 11 外部 API | Open-Meteo・Nominatim・Photon・Wikipedia を Laravel の HTTP クライアント（`Http::get()`）で呼び出し、JSON を表示 |
| 12 フレームワーク | **Laravel 13**（ルーティング・コントローラー・Eloquent・Blade・バリデーション・認証・キャッシュ・テスト） |
| 13 Composer | `composer.json` で Laravel 本体を導入（`vendor/` は提出物に含めない） |
| 14 UI/UX | カード型のデザイン、スマホ対応、地図（Leaflet）、ドラッグ＆ドロップ（SortableJS）、入力候補（キーボード操作・日本語入力に対応）、二重送信の防止、日本語のエラーメッセージ |
| 15 その他 | CSRF 対策（`@csrf`）、XSS 対策（`{{ }}` で自動エスケープ）、パスワードのハッシュ化、他人のプランは 404（ルートモデルバインディング + `scopeBindings`）、自動テスト（PHPUnit） |

### 素の PHP 版との書き方の違い（例）

| やること | 素の PHP 版（`travel_plan/`） | Laravel 版 |
|---|---|---|
| URL と処理の対応 | `plan.php?id=3` のように 1 ファイル = 1 ページ | `routes/web.php` に `/plans/{plan}` と書く |
| GET / POST の受け取り | `$_GET['q']` / `$_POST['title']` | `$request->query('q')` / `$request->validate([...])` |
| DB の操作 | PDO で SQL を書く | `$user->plans()->search($q)->paginate(6)` |
| 入力チェック | `if` 文で 1 つずつ | ルールを並べる（`'title' => ['required', 'max:50']`） |
| 共通部品 | `require 'header.php'` | `@include('header')` |
| リダイレクト | `header('Location: ...'); exit;` | `return redirect()->route(...)` |
| ログイン | `$_SESSION['user']` を自分で管理 | `Auth::attempt()` / `auth` ミドルウェア |
| 他人のプランの防止 | 毎回 SQL に `user_id = ?` を付ける | `{plan}` を自分のプランからだけ探すように 1 か所で設定 |

## 使用している外部サービス（すべて無料・API キー不要）

- [Open-Meteo](https://open-meteo.com/)：天気予報・地名検索（CC BY 4.0）
- [OpenStreetMap Nominatim](https://nominatim.openstreetmap.org/)：観光地の緯度経度（利用規約に従い、日程の登録時のみ呼び出し。入力補完には使わない）
- [Photon](https://photon.komoot.io/)：入力中の地名候補（OpenStreetMap のデータ）
- [Wikipedia API](https://ja.wikipedia.org/w/api.php)：周辺のおすすめスポット・観光地の入力候補（記事の位置情報・説明・画像。CC BY-SA）
- [SortableJS](https://sortablejs.github.io/Sortable/)：ドラッグ＆ドロップ
- [Leaflet](https://leafletjs.com/) + [OpenStreetMap](https://www.openstreetmap.org/copyright) のタイル：地図表示

## セキュリティ・機密情報

- `.env`（暗号化キー `APP_KEY` などを含む設定ファイル）は提出物に含めていません。`.env.example` をコピーし、`php artisan key:generate` で作成してください。
- DB のパスワードはありません（SQLite のため不要）。
- 提出用 zip には `vendor/`・`.env`・`database/database.sqlite`・ログ・アップロード画像を含めません。

## 提出用 zip の作り方

```bash
cd ..   # travel_plan_laravel の 1 つ上のフォルダ
zip -r php_01_東京太郎.zip travel_plan_laravel \
  -x "travel_plan_laravel/vendor/*" "travel_plan_laravel/.env" "travel_plan_laravel/database/*.sqlite*" \
     "travel_plan_laravel/storage/logs/*.log" "travel_plan_laravel/storage/framework/views/*.php" \
     "travel_plan_laravel/storage/framework/cache/data/*" "travel_plan_laravel/storage/framework/testing/disks/*" \
     "travel_plan_laravel/public/uploads/*.*" "travel_plan_laravel/.phpunit.result.cache" "*.DS_Store"
```

`storage/` のフォルダ自体（中の `.gitignore`）は Laravel の動作に必要なので残します。

## AI の活用について

Claude Code を補助として使いました。

- 先に素の PHP で同じアプリ（`travel_plan/`）を作り、それを Laravel に移す作業で、Laravel の書き方（ルーティングやバリデーションなど）を Claude Code に聞きながら進めました。
- 出てきたコードは素の PHP 版と見比べて、同じ処理が Laravel ではどう書けるかを確認しました（上の「書き方の違い」の表にまとめています）。
- 実際に操作して気づいた点を直しました。
  - Enter を連打すると予定が二重に登録される → 同じ予定が続けて届いたら 1 件だけ登録するようにした
  - 入力候補が遅い → 外部 API の結果をキャッシュするようにした
  - 「スカイツリー」と入力しても「東京スカイツリー」が候補に出ない → 観光地の候補に Wikipedia の検索を追加した
  - 「京都」「金沢」の場所が別の地名になる → 「市」付きの地名を優先して探すようにした
- MAMP で動かすと PHP のバージョンや URL の設定（`mod_rewrite`）の違いで動かなかったため、原因を調べて MAMP の初期設定のままでも動くようにしました。
