<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // URL の {plan} は「ログイン中のユーザーのプラン」からだけ探す
        // 他人のプラン ID を指定しても 404 になり、見ることも変更することもできない
        Route::bind('plan', fn (string $id) => request()->user()?->plans()->findOrFail($id) ?? abort(404));

        // ページ番号のリンクは自前の CSS（.pagination）で表示する
        Paginator::defaultView('pagination');
    }
}
