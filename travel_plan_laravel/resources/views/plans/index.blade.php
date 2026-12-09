@extends('layouts.app', ['title' => 'プラン一覧'])

@section('content')
    <div class="page-head">
        <h1>わたしの旅行プラン</h1>
        {{-- GET で検索（URL に ?q=キーワード が付く） --}}
        <form action="{{ route('home') }}" method="get" class="search">
            <input type="search" name="q" value="{{ $keyword }}" placeholder="タイトル・行き先で検索">
            <button type="submit" class="btn btn-small">検索</button>
        </form>
    </div>

    @if ($keyword !== '')
        <p class="muted">「{{ $keyword }}」の検索結果：{{ $plans->total() }} 件
            <a href="{{ route('home') }}" class="small">検索をクリア</a></p>
    @endif

    @if ($plans->isEmpty())
        <div class="card empty">
            @if ($keyword !== '')
                <p>該当するプランはありません。</p>
            @else
                <p>まだプランがありません。</p>
                <a href="{{ route('plans.create') }}" class="btn">＋ 最初の旅を計画する</a>
            @endif
        </div>
    @else
        <div class="plan-grid">
            @foreach ($plans as $plan)
                @php($status = $plan->status())
                <a href="{{ route('plans.show', $plan) }}" class="card plan-card">
                    <div class="plan-cover">
                        @if ($plan->coverUrl())
                            <img src="{{ $plan->coverUrl() }}" alt="">
                        @else
                            <div class="cover-placeholder">🧳</div>
                        @endif
                        <span class="badge badge-{{ $status['class'] }}">{{ $status['label'] }}</span>
                    </div>
                    <div class="plan-body">
                        <h2>{{ $plan->title }}</h2>
                        <p class="muted">📍 {{ $plan->destination }}</p>
                        <p class="small">
                            {{ jp_date($plan->start_date) }} 〜 {{ jp_date($plan->end_date) }}
                            ・{{ $plan->lengthLabel() }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- ページ番号（?page=2 など） --}}
        {{ $plans->links() }}
    @endif
@endsection
