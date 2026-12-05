<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployee
{
    /**
     * 社員向け画面を、初回登録を終えた社員だけに許可する。
     * 管理者と初回登録前の社員は、それぞれのホーム・初回登録へ案内する。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->role !== 'employee') {
            return redirect()->route('home');
        }

        if (! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        return $next($request);
    }
}
