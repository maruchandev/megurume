<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordResetRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use SensitiveParameter;

class PasswordResetController extends Controller
{
    public function edit(PasswordResetService $reset, #[SensitiveParameter] string $token): Response
    {
        $valid = $reset->isValid($token);

        return response()->view('auth.reset-password', [
            'token' => $valid ? $token : null,
        ], $valid ? 200 : 410)->withHeaders([
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function update(UpdatePasswordResetRequest $request, PasswordResetService $reset): RedirectResponse
    {
        $data = $request->validated();

        if (! $reset->reset($data['token'], $data['password'])) {
            return redirect()->route('login')->withErrors([
                'password_reset' => '再設定リンクが無効です。管理者に再送をご依頼ください。',
            ]);
        }

        return redirect()->route('login')->with('status', 'パスワードを再設定しました。');
    }
}
