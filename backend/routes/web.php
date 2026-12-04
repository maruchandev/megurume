<?php

use App\Http\Controllers\Auth\InitialSetupController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RestaurantDetailController;
use App\Http\Controllers\FavoriteController;

// ログイン画面
Route::view('/login', 'auth.login')->name('login');

// ログイン処理
Route::post('/login', [LoginController::class, 'store'])
    ->name('login.store');

// ログインした人だけが利用できるURL
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    Route::get('/', function (Request $request) {
        $user = $request->user();

        // URLを直接開いた場合も、初回登録へ案内する
        if ($user->role === 'employee' && ! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        // ホーム画面ができるまでの確認用表示
        return view('auth.status', [
            'message' => $user->role === 'admin'
                ? '管理者ホーム：ログイン成功'
                : '社員ホーム：ログイン成功',
            'user' => $user,
        ]);
    })->name('home');

    Route::get('/initial-setup', [InitialSetupController::class, 'edit'])
        ->name('initial-setup');

    Route::put('/initial-setup', [InitialSetupController::class, 'update'])
        ->name('initial-setup.update');
    // 店舗詳細画面
    Route::get(
        '/restaurants/{restaurant}',
        [RestaurantDetailController::class, 'show']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.show');


    // お気に入り登録
    Route::post(
        '/restaurants/{restaurant}/favorite',
        [FavoriteController::class, 'store']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.favorite.store');

    // お気に入り解除
    Route::delete(
        '/restaurants/{restaurant}/favorite',
        [FavoriteController::class, 'destroy']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.favorite.destroy');
});
