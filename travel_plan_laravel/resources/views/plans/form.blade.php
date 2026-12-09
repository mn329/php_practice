@extends('layouts.app', ['title' => $plan->exists ? 'プランを編集' : '新しい旅を計画', 'useMap' => true])

@php
    // 優先順：エラーで戻ってきた値（old） > 既存のプラン > 初期値
    $form = [
        'title'       => old('title', $plan->title),
        'destination' => old('destination', $plan->destination),
        'start_date'  => old('start_date', $plan->start_date?->toDateString()),
        'end_date'    => old('end_date', $plan->end_date?->toDateString()),
        'budget'      => old('budget', $plan->exists ? $plan->budget : ''),
        'memo'        => old('memo', $plan->memo),
        'lat'         => old('lat', $plan->dest_lat),
        'lng'         => old('lng', $plan->dest_lng),
        'country'     => old('country', $plan->dest_country),
    ];
@endphp

@section('content')
<section class="card form-card">
    <h1>{{ $plan->exists ? 'プランを編集' : '新しい旅を計画' }}</h1>
    <form action="{{ $plan->exists ? route('plans.update', $plan) : route('plans.store') }}" method="post" enctype="multipart/form-data" class="form">
        @csrf
        @if ($plan->exists)
            @method('PUT')
        @endif

        <label>
            タイトル <span class="req">必須</span>
            <input type="text" name="title" value="{{ $form['title'] }}" maxlength="50" placeholder="例：秋の京都 紅葉めぐり" required>
        </label>
        <label>
            行き先 <span class="req">必須</span>
            <input type="text" name="destination" value="{{ $form['destination'] }}" maxlength="30" placeholder="例：京都市 / 那覇市 / Kyoto" required data-suggest="city">
            <small class="muted">候補から選ぶと地図がその場所へ移動します。地図をクリックすると中心の位置を調整できます。</small>
        </label>
        <input type="hidden" name="lat" value="{{ $form['lat'] }}">
        <input type="hidden" name="lng" value="{{ $form['lng'] }}">
        <input type="hidden" name="country" value="{{ $form['country'] }}">
        <div id="dest-map" class="map map-small"></div>
        <p id="dest-map-note" class="small muted"></p>
        <div class="form-row">
            <label>
                出発日 <span class="req">必須</span>
                <input type="date" name="start_date" value="{{ $form['start_date'] }}" required>
            </label>
            <label>
                帰着日 <span class="req">必須</span>
                <input type="date" name="end_date" value="{{ $form['end_date'] }}" required>
            </label>
        </div>
        <label>
            予算（円）
            <input type="number" name="budget" value="{{ $form['budget'] }}" min="0" step="1" placeholder="例：50000">
        </label>
        <label>
            メモ
            <textarea name="memo" rows="4" maxlength="1000" placeholder="旅の目的、同行者、予約番号など">{{ $form['memo'] }}</textarea>
        </label>
        <label>
            表紙画像（jpg / png / gif / webp、2MB まで）
            <input type="file" name="cover" accept="image/jpeg,image/png,image/gif,image/webp">
        </label>
        @if ($plan->coverUrl())
            <div class="current-cover">
                <img src="{{ $plan->coverUrl() }}" alt="現在の表紙">
                <label class="checkbox"><input type="checkbox" name="remove_cover" value="1"> 表紙画像を削除する</label>
            </div>
        @endif

        <div class="form-actions">
            <a href="{{ $plan->exists ? route('plans.show', $plan) : route('home') }}" class="btn btn-outline">キャンセル</a>
            <button type="submit" class="btn">{{ $plan->exists ? '更新する' : '作成する' }}</button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script src="{{ versioned_asset('js/suggest.js') }}"></script>
<script>
// 行き先の位置を地図で確認・調整する
window.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.form-card form');
    const input = form.destination;
    const note = document.getElementById('dest-map-note');
    const map = L.map('dest-map').setView([36.5, 137.5], 5); // 初期表示は日本全体
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    let marker = null;
    const setMarker = (lat, lng, zoom) => {
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng], { draggable: true }).addTo(map).on('dragend', (e) => {
            const p = e.target.getLatLng();
            savePoint(p.lat, p.lng);
        });
        map.flyTo([lat, lng], zoom ?? Math.max(map.getZoom(), 11), { duration: 0.8 });
    };
    const savePoint = (lat, lng) => {
        form.lat.value = lat.toFixed(6);
        form.lng.value = lng.toFixed(6);
        note.textContent = 'この位置を行き先の中心として保存します（天気・地図・おすすめスポットの基準になります）。';
    };

    // 編集時は保存済みの位置を表示
    if (form.lat.value !== '') {
        setMarker(Number(form.lat.value), Number(form.lng.value), 11);
        note.textContent = '保存済みの位置です。地図をクリックするかピンをドラッグすると調整できます。';
    } else {
        note.textContent = '行き先を候補から選ぶか、地図をクリックして位置を指定してください（指定しなければ地名から自動で調べます）。';
    }

    // 候補を選んだら地図を移動（suggest.js が発行するイベント）
    input.addEventListener('suggest:select', (e) => {
        const r = e.detail;
        if (r.approx) {
            // 都道府県は中心が山の中などになるため、保存時に県庁所在地で調べ直す
            map.flyTo([r.lat, r.lng], 8, { duration: 0.8 });
            if (marker) { marker.remove(); marker = null; }
            note.textContent = '都道府県を選んだので、県庁所在地を中心にします。別の場所にしたい場合は地図をクリックしてください。';
        } else {
            setMarker(r.lat, r.lng, 11);
            savePoint(r.lat, r.lng);
        }
    });
    // 手で書き換えたら位置はリセット（保存時に地名から調べる）
    input.addEventListener('input', () => {
        if (marker) { marker.remove(); marker = null; }
        note.textContent = '候補から選ぶか、地図をクリックして位置を指定してください（指定しなければ地名から自動で調べます）。';
    });

    map.on('click', (e) => {
        setMarker(e.latlng.lat, e.latlng.lng);
        savePoint(e.latlng.lat, e.latlng.lng);
    });
});
</script>
@endpush
