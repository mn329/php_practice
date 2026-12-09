<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * 新規登録（POST）→ そのままログインしてトップへ
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:20'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // password は User モデルの casts（hashed）で自動的にハッシュ化される
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate(); // セッション固定攻撃対策で ID を作り直す

        return redirect()->route('home')->with('success', "ようこそ、{$user->name} さん！最初の旅を計画しましょう。");
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * ログイン（POST）
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withInput($request->only('email'))
                ->with('error', 'メールアドレスまたはパスワードが違います。');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', 'おかえりなさい、' . $request->user()->name . ' さん！');
    }

    /**
     * ログアウト（POST）。セッションを破棄して CSRF トークンも作り直す
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'ログアウトしました。');
    }
}
