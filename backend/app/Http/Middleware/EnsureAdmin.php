<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 管理者だけが使える画面へのアクセスを制限する。
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // 未ログインはauthミドルウェアが先に止める。ここでは念のため確認する
        if ($user === null) {
            return redirect()->route('login');
        }

        // 社員が管理者画面のURLを直接開いた場合は、ホームへ戻す
        if ($user->role !== 'admin') {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
