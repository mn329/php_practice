<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SuggestController;
use Illuminate\Support\Facades\Route;

// トップ（未ログイン：紹介ページ / ログイン中：プラン一覧。GET の ?q=検索 &page=ページ番号）
Route::get('/', [HomeController::class, 'index'])->name('home');

// ---- 未ログインのときだけ ----
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// ---- ログインが必要 ----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // プランの作成・表示・編集・削除（URL の {plan} は自分のプランだけ。AppServiceProvider で設定）
    Route::resource('plans', PlanController::class)->except('index');

    // 日程・持ち物（{item} などは、そのプランに属するものだけ探す = scopeBindings）
    Route::scopeBindings()->prefix('plans/{plan}')->name('plans.')->group(function () {
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        Route::post('/items/reorder', [ItemController::class, 'reorder'])->name('items.reorder');
        Route::post('/items/optimize', [ItemController::class, 'optimize'])->name('items.optimize');

        Route::post('/checklist', [ChecklistController::class, 'store'])->name('checklist.store');
        Route::post('/checklist/preset', [ChecklistController::class, 'preset'])->name('checklist.preset');
        Route::patch('/checklist/{checklistItem}', [ChecklistController::class, 'toggle'])->name('checklist.toggle');
        Route::delete('/checklist/{checklistItem}', [ChecklistController::class, 'destroy'])->name('checklist.destroy');
    });

    // JavaScript から呼ぶ JSON（入力候補・周辺のおすすめスポット）
    Route::get('/suggest', [SuggestController::class, 'suggest'])->name('suggest');
    Route::get('/spots', [SuggestController::class, 'spots'])->name('spots');
});
