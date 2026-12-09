@extends('layouts.app', ['title' => $plan->title, 'useMap' => true])

@section('content')
<!-- プラン概要 -->
<section class="plan-hero card">
    <div class="plan-hero-cover">
        @if ($plan->coverUrl())
            <img src="{{ $plan->coverUrl() }}" alt="">
        @else
            <div class="cover-placeholder">🧳</div>
        @endif
    </div>
    <div class="plan-hero-body">
        <span class="badge badge-{{ $status['class'] }}">{{ $status['label'] }}</span>
        <h1>{{ $plan->title }}</h1>
        <p class="muted">📍 {{ $plan->destination }}
            ・{{ jp_date($plan->start_date) }} 〜 {{ jp_date($plan->end_date) }}
            （{{ $plan->lengthLabel() }}）</p>
        @if ($plan->memo !== '')
            <p class="memo">{!! nl2br(e($plan->memo)) !!}</p>
        @endif
        <div class="hero-buttons">
            <a href="{{ route('plans.edit', $plan) }}" class="btn btn-small btn-outline">✏️ 編集</a>
            <form action="{{ route('plans.destroy', $plan) }}" method="post" class="inline" onsubmit="return confirm('このプランを削除しますか？（元に戻せません）');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-small btn-danger">🗑 削除</button>
            </form>
        </div>
    </div>
</section>

<div class="plan-layout">
    <!-- 左：日程 -->
    <div class="plan-main">
        <section class="card">
            <h2>🗓️ 日程</h2>
            <p class="small muted">⠿ をドラッグすると順番や日を入れ替えられます。</p>
            <p id="reorder-message" class="small text-danger" hidden></p>
            @foreach ($days as $d => $date)
                <div class="day">
                    <div class="day-head">
                        <h3><span class="day-no">{{ $d }}日目</span> {{ jp_date($date) }}</h3>
                        @if (($dayPoints[$d] ?? 0) >= 2)
                            <span class="small muted">移動 約 {{ number_format($dayDistance[$d], 1) }} km（直線）</span>
                        @endif
                        @if (($dayPoints[$d] ?? 0) >= 3)
                            <form action="{{ route('plans.items.optimize', $plan) }}" method="post" class="inline">
                                @csrf
                                <input type="hidden" name="day" value="{{ $d }}">
                                <button type="submit" class="btn btn-small btn-outline" title="最初の予定を出発地点にして、移動距離が短くなる順に並べ替えます">🔀 最短ルート順</button>
                            </form>
                        @endif
                    </div>
                    <!-- 予定が無い日もドロップ先になるよう ul は常に出す -->
                    <ul class="timeline" data-day="{{ $d }}">
                        @foreach ($itemsByDay[$d] ?? [] as $item)
                            <li data-id="{{ $item->id }}">
                                <span class="handle" title="ドラッグして並び替え" aria-hidden="true">⠿</span>
                                <span class="num {{ $item->hasPoint() ? '' : 'no-pin' }}" title="{{ $item->hasPoint() ? '地図のピン番号' : '地図上の場所が見つかりませんでした' }}">{{ $numbers[$item->id] }}</span>
                                <span class="time">{{ $item->time !== '' ? $item->time : '--:--' }}</span>
                                <div class="timeline-body">
                                    <strong>{{ $item->place }}</strong>
                                    @if ($item->cost > 0)
                                        <span class="cost">{{ yen($item->cost) }}</span>
                                    @endif
                                    @if ($item->memo !== '')
                                        <p class="small muted">{!! nl2br(e($item->memo)) !!}</p>
                                    @endif
                                </div>
                                <form action="{{ route('plans.items.destroy', [$plan, $item]) }}" method="post" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-button" title="削除" aria-label="削除">×</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    @if (empty($itemsByDay[$d]))
                        <p class="muted small empty-day">予定はまだありません。</p>
                    @endif
                </div>
            @endforeach

            <h3 class="sub-heading">予定を追加</h3>
            <form action="{{ route('plans.items.store', $plan) }}" method="post" class="form item-form">
                @csrf
                <div class="form-row">
                    <label>
                        日
                        <select name="day">
                            @foreach ($days as $d => $date)
                                <option value="{{ $d }}" @selected(old('day') == $d)>{{ $d }}日目（{{ jp_date($date) }}）</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        時刻
                        <input type="time" name="time" value="{{ old('time') }}">
                    </label>
                </div>
                <label>
                    場所・やること <span class="req">必須</span>
                    <input type="text" name="place" value="{{ old('place') }}" maxlength="50" placeholder="例：清水寺" required
                           data-suggest="spot"
                           data-lat="{{ $location['lat'] ?? '' }}"
                           data-lng="{{ $location['lng'] ?? '' }}">
                </label>
                <input type="hidden" name="lat" value="">
                <input type="hidden" name="lng" value="">
                <div class="form-row">
                    <label>
                        費用（円）
                        <input type="number" name="cost" value="{{ old('cost') }}" min="0" step="1" placeholder="0">
                    </label>
                    <label>
                        メモ
                        <input type="text" name="memo" value="{{ old('memo') }}" maxlength="200" placeholder="例：拝観料 400円">
                    </label>
                </div>
                <button type="submit" class="btn">＋ 追加</button>
                <p class="small muted">観光地や店名を入力すると候補が出ます。地図にも自動でピンが立ちます。</p>
            </form>
        </section>

        <!-- 地図 -->
        <section class="card">
            <div class="section-head">
                <h2>🗺️ 地図</h2>
                @if ($location)
                    <button type="button" id="spots-toggle" class="btn btn-small btn-outline" aria-pressed="false">📍 おすすめスポットを表示</button>
                @endif
            </div>
            @if ($location)
                <div id="spot-filters" class="chips" hidden>
                    <button type="button" class="chip" data-cat="">すべて <span class="count"></span></button>
                    @foreach ($categories as $key => $c)
                        <button type="button" class="chip" data-cat="{{ $key }}">{{ $c['label'] }} <span class="count"></span></button>
                    @endforeach
                </div>
                <div class="map-wrap">
                    <div id="map" class="map"></div>
                    <button type="button" id="spots-here" class="btn btn-small map-float" hidden>🔍 この周辺を探す</button>
                </div>
                <p id="spots-status" class="small muted">
                    {{ $pins ? '' : '日程に観光地を追加すると、ここにピンが表示されます。' }}
                </p>
                <ul id="spot-list" class="spot-list" hidden></ul>
            @else
                <p class="muted small">行き先の場所が見つからないため地図を表示できません。<a href="{{ route('plans.edit', $plan) }}">編集画面</a>の地図で位置を指定してください。</p>
            @endif
        </section>
    </div>

    <!-- 右：予算・天気・持ち物 -->
    <aside class="plan-side">
        <section class="card">
            <h2>💰 予算</h2>
            <p class="budget-total">{{ yen($totalCost) }} <span class="muted small">/ {{ $budget > 0 ? yen($budget) : '予算未設定' }}</span></p>
            @if ($budget > 0)
                <div class="progress {{ $remaining < 0 ? 'over' : '' }}"><span style="width: {{ $usedRate }}%"></span></div>
                <p class="small {{ $remaining < 0 ? 'text-danger' : 'muted' }}">
                    {{ $remaining >= 0 ? '残り ' . yen($remaining) : yen(-$remaining) . ' オーバー！' }}
                </p>
            @endif
        </section>

        <section class="card">
            <h2>🌤️ 現地の天気</h2>
            @if (isset($weather['error']))
                <p class="small muted">{{ $weather['error'] }}</p>
            @else
                <p class="small muted">{{ $plan->destination }} の 16 日間予報</p>
                @if ($plan->start_date->toDateString() > end($weather['days'])['date'])
                    <p class="small notice">出発日が近づくと（約 2 週間前から）旅行中の天気が表示されます。</p>
                @endif
                <ul class="weather-list">
                    @foreach ($weather['days'] as $w)
                        @php($inTrip = $w['date'] >= $plan->start_date->toDateString() && $w['date'] <= $plan->end_date->toDateString())
                        <li class="{{ $inTrip ? 'in-trip' : '' }}">
                            <span class="w-date">{{ jp_date($w['date']) }}</span>
                            <span class="w-icon" title="{{ $w['label'] }}">{{ $w['icon'] }}</span>
                            <span class="w-temp">{{ round($w['max']) }}° / {{ round($w['min']) }}°</span>
                            <span class="w-rain">☂ {{ $w['rain'] }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <h2>🎒 持ち物 <span class="small muted">{{ $doneCount }} / {{ $checklist->count() }}</span></h2>
            @if ($checklist->isNotEmpty())
                <ul class="checklist">
                    @foreach ($checklist as $c)
                        <li class="{{ $c->is_done ? 'done' : '' }}">
                            <form action="{{ route('plans.checklist.toggle', [$plan, $c]) }}" method="post" class="inline grow">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="check-button">
                                    <span class="box">{{ $c->is_done ? '✓' : '' }}</span>{{ $c->label }}
                                </button>
                            </form>
                            <form action="{{ route('plans.checklist.destroy', [$plan, $c]) }}" method="post" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-button" title="削除" aria-label="削除">×</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form action="{{ route('plans.checklist.store', $plan) }}" method="post" class="add-row">
                @csrf
                <input type="text" name="label" maxlength="30" placeholder="例：充電器" required>
                <button type="submit" class="btn btn-small">追加</button>
            </form>
            @if ($packing)
                <div class="packing">
                    <p class="small"><strong>💡 おすすめの持ち物</strong></p>
                    @foreach ($packing as $p)
                        <form action="{{ route('plans.checklist.store', $plan) }}" method="post" class="inline">
                            @csrf
                            <input type="hidden" name="label" value="{{ $p['label'] }}">
                            <button type="submit" class="chip" title="{{ $p['reason'] }}">＋ {{ $p['label'] }}</button>
                        </form>
                    @endforeach
                    <ul class="packing-reasons small muted">
                        @foreach (array_unique(array_column($packing, 'reason')) as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($checklist->isEmpty())
                <form action="{{ route('plans.checklist.preset', $plan) }}" method="post">
                    @csrf
                    <button type="submit" class="link-button small">定番の持ち物をまとめて追加</button>
                </form>
            @endif
        </section>
    </aside>
</div>
@endsection

@push('scripts')
@if ($location)
<!-- 地図用のデータを PHP から JavaScript へ渡す -->
<script id="map-data" type="application/json">{!! json_encode([
    'center'      => $location + ['name' => $plan->destination],
    'pins'        => $pins,
    'planId'      => $plan->id,
    'csrfToken'   => csrf_token(),
    'urls'        => ['spots' => route('spots'), 'itemStore' => route('plans.items.store', $plan)],
    'days'        => collect($days)->map(fn ($date, $d) => ['day' => $d, 'label' => "{$d}日目（" . jp_date($date) . '）'])->values(),
    'addedPlaces' => $plan->items->pluck('place'),
    'categories'  => array_map(fn ($c) => $c['label'], $categories),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ versioned_asset('js/plan-map.js') }}" defer></script>
@endif

<!-- ドラッグ＆ドロップ（SortableJS）と入力候補 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.6/Sortable.min.js"></script>
<script src="{{ versioned_asset('js/suggest.js') }}"></script>
<script>
// 並び替えたら保存して再読み込み（地図の番号や距離も更新される）
const saveOrder = async () => {
    const body = new FormData();
    document.querySelectorAll('.timeline[data-day]').forEach((ul) => {
        ul.querySelectorAll('li[data-id]').forEach((li) => {
            body.append(`days[${ul.dataset.day}][]`, li.dataset.id);
        });
    });
    try {
        const res = await fetch(@json(route('plans.items.reorder', $plan)), {
            method: 'POST',
            body,
            // Laravel の CSRF 対策：トークンをヘッダーで送る。JSON で結果を受け取る
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        });
        if (!res.ok) throw new Error();
        location.reload();
    } catch {
        const msg = document.getElementById('reorder-message');
        msg.textContent = '並び替えを保存できませんでした。ページを再読み込みしてやり直してください。';
        msg.hidden = false;
    }
};

document.querySelectorAll('.timeline[data-day]').forEach((ul) => {
    new Sortable(ul, {
        group: 'items',      // 別の日へも移動できる
        handle: '.handle',
        animation: 150,
        ghostClass: 'dragging',
        onEnd: (e) => {
            if (e.from !== e.to || e.oldIndex !== e.newIndex) saveOrder();
        },
    });
});
</script>
@endpush
