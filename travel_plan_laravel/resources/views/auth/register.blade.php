@extends('layouts.app', ['title' => '新規登録'])

@section('content')
<section class="auth-card card">
    <h1>新規登録</h1>
    <form action="{{ route('register') }}" method="post" class="form">
        @csrf
        <label>
            ニックネーム
            <input type="text" name="name" value="{{ old('name') }}" maxlength="20" required>
        </label>
        <label>
            メールアドレス
            <input type="email" name="email" value="{{ old('email') }}" required>
        </label>
        <label>
            パスワード（8 文字以上）
            <input type="password" name="password" minlength="8" required>
        </label>
        <button type="submit" class="btn btn-block">登録する</button>
    </form>
    <p class="center small">アカウントをお持ちの方は <a href="{{ route('login') }}">ログイン</a></p>
</section>
@endsection
