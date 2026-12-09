@extends('layouts.app', ['title' => 'ログイン'])

@section('content')
<section class="auth-card card">
    <h1>ログイン</h1>
    <form action="{{ route('login') }}" method="post" class="form">
        @csrf
        <label>
            メールアドレス
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>
            パスワード
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn-block">ログイン</button>
    </form>
    <p class="center small">はじめての方は <a href="{{ route('register') }}">新規登録</a></p>
</section>
@endsection
