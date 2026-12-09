{{-- 共通ヘッダー --}}
<header class="site-header">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="logo">✈️ TabiPlan</a>
        <nav class="nav">
            @auth
                <span class="nav-user">{{ auth()->user()->name }} さん</span>
                <a href="{{ route('home') }}">プラン一覧</a>
                <a href="{{ route('plans.create') }}" class="btn btn-small">＋ 新しい旅</a>
                <form action="{{ route('logout') }}" method="post" class="inline">
                    @csrf
                    <button type="submit" class="link-button">ログアウト</button>
                </form>
            @else
                <a href="{{ route('login') }}">ログイン</a>
                <a href="{{ route('register') }}" class="btn btn-small">新規登録</a>
            @endauth
        </nav>
    </div>
</header>
