<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateInitialSetupRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class InitialSetupController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'employee') {
            return redirect()->route('home');
        }

        if ($user->is_initial_setup_completed === true) {
            return redirect()->route('home');
        }

        return view('auth.initial-setup', [
            'user' => $user,
        ]);
    }

    public function update(
        UpdateInitialSetupRequest $request
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validated();

        $user->full_name_kana = $data['full_name_kana'];
        $user->phone_number = $data['phone_number'];
        $user->username = $data['username'];
        // 入力がハッシュ形式の文字列でも、入力されたパスワードとしてハッシュ化する。
        $user->password = Hash::make($data['password']);
        $user->is_initial_setup_completed = true;

        $user->save();

        return redirect()->route('home');
    }
}
