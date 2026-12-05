<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $userId = $request->user()->getKey();
        $newPassword = $request->validated('password');

        try {
            DB::transaction(function () use ($userId, $request, $newPassword): void {
                // 再設定や管理者の編集が並行しても、更新直前の本人情報で確認する。
                $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
                abort_unless($user->role === 'employee' && $user->is_initial_setup_completed, 403);

                if ($newPassword !== null && ! Hash::check($request->validated('current_password'), $user->password)) {
                    throw ValidationException::withMessages([
                        'current_password' => '現在のパスワードが正しくありません。',
                    ])->errorBag('profile')->redirectTo(route('profile.show'));
                }

                if ($request->validated('email') !== $user->email || $newPassword !== null) {
                    // トークンはメールアドレスをキーにしているため、変更前のアドレスの分を失効させる。
                    Password::broker()->deleteToken($user);
                }

                $user->fill($request->safe()->only(['username', 'full_name', 'full_name_kana', 'phone_number', 'email']));

                if ($newPassword !== null) {
                    $user->password = Hash::make($newPassword);
                }

                $user->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => UpdateProfileRequest::DUPLICATE_EMAIL_MESSAGE,
            ])->errorBag('profile')->redirectTo(route('profile.show'));
        }

        if ($newPassword !== null) {
            $request->session()->regenerate(true);
        }

        return redirect()->route('profile.show')->with('status', 'プロフィールを更新しました。');
    }
}
