<?php

use App\Http\Controllers\Auth\InitialSetupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\RestaurantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

        // 社員のホーム画面は店舗一覧
        if ($user->role === 'employee') {
            return redirect()->route('restaurants.index');
        }

        // 管理者ホーム画面ができるまでの確認用表示
        return view('auth.status', [
            'message' => '管理者ホーム：ログイン成功',
            'user' => $user,
        ]);
    })->name('home');

    // 店舗は社員だけが操作できる。管理者向けの画面は別に作成する
    Route::middleware('employee')->group(function () {
        Route::get('/restaurants', [RestaurantController::class, 'index'])
            ->name('restaurants.index');
        Route::get('/restaurants/create', [RestaurantController::class, 'create'])
            ->name('restaurants.create');
        Route::post('/restaurants', [RestaurantController::class, 'store'])
            ->name('restaurants.store');
        Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])
            ->name('restaurants.show');
        Route::get('/restaurants/{restaurant}/edit', [RestaurantController::class, 'edit'])
            ->name('restaurants.edit');
        Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update'])
            ->name('restaurants.update');
        Route::delete('/restaurants/{restaurant}', [RestaurantController::class, 'destroy'])
            ->name('restaurants.destroy');

        Route::post('/restaurants/{restaurant}/favorite', [FavoriteController::class, 'store'])
            ->name('restaurants.favorite.store');
        Route::delete('/restaurants/{restaurant}/favorite', [FavoriteController::class, 'destroy'])
            ->name('restaurants.favorite.destroy');
    });

    Route::get('/initial-setup', [InitialSetupController::class, 'edit'])
        ->name('initial-setup');

    Route::put('/initial-setup', [InitialSetupController::class, 'update'])
        ->name('initial-setup.update');
});
