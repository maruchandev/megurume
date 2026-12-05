<x-layouts.app title="マイページ">
    @php
        $fields = [
            'username' => ['label' => 'ユーザー名', 'type' => 'text', 'length' => 50, 'autocomplete' => 'nickname'],
            'full_name' => ['label' => '氏名', 'type' => 'text', 'length' => 100, 'autocomplete' => 'name'],
            'full_name_kana' => ['label' => 'フリガナ', 'type' => 'text', 'length' => 100, 'autocomplete' => 'off'],
            'phone_number' => ['label' => '電話番号', 'type' => 'tel', 'length' => 20, 'autocomplete' => 'tel'],
            'email' => ['label' => 'メールアドレス', 'type' => 'email', 'length' => 254, 'autocomplete' => 'email'],
        ];
        $passwordFields = [
            'current_password' => '現在のパスワード',
            'password' => '新しいパスワード',
            'password_confirmation' => '新しいパスワード（確認用）',
        ];
        $inputClass = 'mt-1 block w-full rounded-lg border border-stone-400 px-3 py-2 focus:border-amber-800 focus:outline-2 focus:outline-offset-1 focus:outline-amber-800';
        $buttonClass = 'min-h-11 cursor-pointer rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800';
    @endphp

    <main class="mx-auto max-w-2xl space-y-5 px-4 py-8 sm:py-12">
        <h1 class="text-2xl font-semibold">マイページ</h1>

        @if (session('status'))
            <p class="rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-green-900" role="status">
                {{ session('status') }}
            </p>
        @endif

        <div class="rounded-xl border border-stone-200 p-5 sm:p-7">
            <dl class="divide-y divide-stone-200">
                @foreach ($fields as $name => $field)
                    <div class="grid gap-1 py-3 sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                        <dt class="font-medium text-stone-700">{{ $field['label'] }}</dt>
                        <dd class="min-w-0 wrap-anywhere">{{ $user->{$name} ?? '未登録' }}</dd>
                    </div>
                @endforeach
            </dl>

            <button id="open-profile-edit" class="{{ $buttonClass }} mt-5" type="button" aria-haspopup="dialog">
                ユーザー情報編集
            </button>
        </div>

        <dialog id="profile-edit" aria-labelledby="profile-edit-title"
            @if ($errors->getBag('profile')->any()) data-reopen @endif
            class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl border border-stone-300 bg-white p-5 text-stone-900 shadow-xl backdrop:bg-stone-900/45 sm:p-7">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="profile-edit-title" class="text-xl font-semibold">ユーザー情報編集</h2>
                <form method="dialog">
                    <button type="submit" class="size-11 cursor-pointer rounded-lg border border-stone-300 hover:bg-stone-100"
                        aria-label="編集画面を閉じる">×</button>
                </form>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                @foreach ($fields as $name => $field)
                    <div>
                        <label for="{{ $name }}" class="font-medium">{{ $field['label'] }}</label>
                        <input class="{{ $inputClass }}" id="{{ $name }}" name="{{ $name }}"
                            type="{{ $field['type'] }}" maxlength="{{ $field['length'] }}"
                            autocomplete="{{ $field['autocomplete'] }}" value="{{ old($name, $user->{$name}) }}"
                            @required(in_array($name, ['full_name', 'email'], true))
                            @error($name, 'profile') aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        @error($name, 'profile')
                            <p id="{{ $name }}-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <fieldset class="space-y-3 border-t border-stone-200 pt-4">
                    <legend class="pr-3 font-semibold">パスワード変更</legend>
                    <p class="text-sm text-stone-600">パスワードを変更するときだけ入力してください。</p>
                    @foreach ($passwordFields as $name => $label)
                        <div>
                            <label for="{{ $name }}" class="font-medium">{{ $label }}</label>
                            <input class="{{ $inputClass }}" id="{{ $name }}" name="{{ $name }}" type="password"
                                autocomplete="{{ $name === 'current_password' ? 'current-password' : 'new-password' }}"
                                @error($name, 'profile') aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                            @error($name, 'profile')
                                <p id="{{ $name }}-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </fieldset>

                <button type="submit" class="{{ $buttonClass }}">完了</button>
            </form>
        </dialog>
    </main>

    @push('scripts')
        <script>
            const profileEdit = document.getElementById('profile-edit');
            document.getElementById('open-profile-edit').addEventListener('click', () => profileEdit.showModal());

            if (profileEdit.hasAttribute('data-reopen')) {
                profileEdit.showModal();
                profileEdit.querySelector('[aria-invalid="true"]')?.focus();
            }
        </script>
    @endpush
</x-layouts.app>
