<?php

use App\Http\Controllers\Admin\ReceiptController as AdminReceiptController;
use App\Http\Controllers\Auth\InitialSetupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ログイン画面
Route::view('/login', 'auth.login')->name('login');

// ログイン処理
Route::post('/login', [LoginController::class, 'store'])
    ->name('login.store');

Route::middleware('throttle:12,1')->group(function () {
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->name('password.update');
});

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

    // 管理者だけが使える領収書の画面
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/receipts', [AdminReceiptController::class, 'index'])
            ->name('receipts.index');
        Route::get('/receipts/{receipt}', [AdminReceiptController::class, 'show'])
            ->whereNumber('receipt')
            ->name('receipts.show');
        Route::get('/receipts/{receipt}/image', [AdminReceiptController::class, 'image'])
            ->whereNumber('receipt')
            ->name('receipts.image');
        Route::post('/receipts/{receipt}/approve', [AdminReceiptController::class, 'approve'])
            ->whereNumber('receipt')
            ->name('receipts.approve');
        Route::post('/receipts/{receipt}/reject', [AdminReceiptController::class, 'reject'])
            ->whereNumber('receipt')
            ->name('receipts.reject');
    });
});
