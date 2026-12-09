@extends('layouts.app')

@section('content')
    <!-- 未ログイン時のトップ -->
    <section class="hero">
        <h1>次の旅を、もっと楽しく。</h1>
        <p>日程・予算・持ち物・現地の天気を、ひとつのプランにまとめて管理できる旅行計画アプリです。</p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="btn">無料ではじめる</a>
            <a href="{{ route('login') }}" class="btn btn-outline">ログイン</a>
        </div>
    </section>
    <section class="features">
        <div class="card feature"><span>🗓️</span><h3>日程づくり</h3><p>何日目の何時にどこへ行くかを整理。</p></div>
        <div class="card feature"><span>💰</span><h3>予算管理</h3><p>費用を入力すると予算との差を自動計算。</p></div>
        <div class="card feature"><span>🌤️</span><h3>現地の天気</h3><p>行き先の天気予報を自動で表示。</p></div>
        <div class="card feature"><span>🎒</span><h3>持ち物リスト</h3><p>準備したものにチェックして忘れ物防止。</p></div>
    </section>
@endsection
