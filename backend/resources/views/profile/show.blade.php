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
    @endphp

    <main class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6 sm:py-12">
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">マイページ</h1>

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.panel>
            <dl class="divide-y divide-stone-200">
                @foreach ($fields as $name => $field)
                    <div class="grid gap-1 py-3 sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                        <dt class="font-medium text-stone-700">{{ $field['label'] }}</dt>
                        <dd class="min-w-0 wrap-anywhere">{{ $user->{$name} ?? '未登録' }}</dd>
                    </div>
                @endforeach
            </dl>

            <x-ui.button id="open-profile-edit" class="mt-5 w-full sm:w-auto" aria-haspopup="dialog">
                ユーザー情報編集
            </x-ui.button>
        </x-ui.panel>

        <dialog id="profile-edit" aria-labelledby="profile-edit-title"
            @if ($errors->getBag('profile')->any()) data-reopen @endif
            class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-2xl border border-stone-200 bg-white p-5 text-stone-900 shadow-xl backdrop:bg-stone-900/45 sm:p-7">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="profile-edit-title" class="text-xl font-semibold">ユーザー情報編集</h2>
                <form method="dialog">
                    <x-ui.button type="submit" variant="secondary" class="size-11"
                        aria-label="編集画面を閉じる">×</x-ui.button>
                </form>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                @foreach ($fields as $name => $field)
                    <x-ui.input :label="$field['label']" :id="$name" :name="$name"
                        :type="$field['type']" :maxlength="$field['length']"
                        :autocomplete="$field['autocomplete']" :value="old($name, $user->{$name})"
                        :error="$errors->getBag('profile')->first($name)"
                        :required="in_array($name, ['full_name', 'email'], true)" />
                @endforeach

                <fieldset class="space-y-3 border-t border-stone-200 pt-4">
                    <legend class="pr-3 font-semibold">パスワード変更</legend>
                    <p class="text-sm text-stone-600">パスワードを変更するときだけ入力してください。</p>
                    @foreach ($passwordFields as $name => $label)
                        <x-ui.input :label="$label" :id="$name" :name="$name" type="password"
                            :autocomplete="$name === 'current_password' ? 'current-password' : 'new-password'"
                            :error="$errors->getBag('profile')->first($name)" />
                    @endforeach
                </fieldset>

                <div class="flex justify-end border-t border-stone-200 pt-4">
                    <x-ui.button type="submit" class="w-full sm:w-auto">完了</x-ui.button>
                </div>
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
