<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- JavaScript から使う URL と CSRF トークン --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="suggest-url" content="{{ route('suggest') }}">
    @endauth
    <title>{{ isset($title) ? $title . ' | TabiPlan' : 'TabiPlan' }}</title>
    @if (!empty($useMap))
        <!-- 地図ライブラリ Leaflet（無料・API キー不要） -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script>
    @endif
    <link rel="stylesheet" href="{{ versioned_asset('css/style.css') }}">
</head>
<body>
{{-- 共通ヘッダー（resources/views/header.blade.php） --}}
@include('header')

<main class="container">
    {{-- フラッシュメッセージ（リダイレクト後に 1 回だけ表示） --}}
    @foreach (['success', 'error'] as $type)
        @if (session($type))
            <div class="flash flash-{{ $type }}">{{ session($type) }}</div>
        @endif
    @endforeach
    {{-- 入力エラー（バリデーション） --}}
    @foreach ($errors->all() as $message)
        <div class="flash flash-error">{{ $message }}</div>
    @endforeach

    @yield('content')
</main>

{{-- 共通フッター（resources/views/footer.blade.php） --}}
@include('footer')

<script src="{{ versioned_asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
