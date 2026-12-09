<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    private const PER_PAGE = 6;

    /**
     * 未ログイン：アプリの紹介 / ログイン中：自分のプラン一覧
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return view('home');
        }

        // GET パラメータ：検索キーワード（?q=）。ページ番号（?page=）は paginate() が読み取る
        $keyword = trim((string) $request->query('q', ''));

        $plans = $user->plans()
            ->search($keyword)
            ->orderBy('start_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString(); // ページ番号のリンクに ?q= を引き継ぐ

        return view('plans.index', compact('plans', 'keyword'));
    }
}
