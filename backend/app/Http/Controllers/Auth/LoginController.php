<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    private const LOGIN_ERROR_MESSAGE = '社員IDかパスワードが違います';

    private const LOGIN_RESTRICTED_MESSAGE = 'ログインが制限されています。管理者に連絡をしてください';

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $result = DB::transaction(function () use ($credentials) {
            // 削除済みも含めて検索する
            $user = User::withTrashed()
                ->where('employee_id', $credentials['employee_id'])
                ->lockForUpdate()
                ->first();

            // 社員IDが存在しない
            if ($user === null) {
                return [
                    'error' => self::LOGIN_ERROR_MESSAGE,
                ];
            }

            // 削除済みアカウント
            if ($user->trashed()) {
                return [
                    'error' => self::LOGIN_ERROR_MESSAGE,
                ];
            }

            // パスワードが違う
            if (Hash::check($credentials['password'], $user->password) === false) {
                if ($user->failed_login_attempts < 5) {
                    $user->increment('failed_login_attempts');
                }

                return [
                    'error' => self::LOGIN_ERROR_MESSAGE,
                ];
            }

            // 社員ID・パスワードが正しくても、連続5回失敗していたら拒否する
            if ($user->failed_login_attempts >= 5) {
                return [
                    'error' => self::LOGIN_RESTRICTED_MESSAGE,
                ];
            }

            // 認証成功時は失敗回数を0に戻す
            $user->failed_login_attempts = 0;
            $user->save();

            return [
                'user' => $user,
            ];
        });

        // エラーがあればログイン画面へ戻す
        if (isset($result['error'])) {
            return back()
                ->withErrors([
                    'employee_id' => $result['error'],
                ])
                ->onlyInput('employee_id');
        }

        // 認証できたユーザーをログイン状態にする
        $user = $result['user'];

        Auth::login($user);

        $request->session()->regenerate();

        // 初回登録が終わっていない社員は登録画面へ
        if ($user->role === 'employee') {
            if ($user->is_initial_setup_completed === false) {
                return redirect()->route('initial-setup');
            }
        }

        return redirect()->route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
