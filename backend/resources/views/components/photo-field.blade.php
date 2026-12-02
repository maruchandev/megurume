@props(['name', 'label', 'current' => null])

<div data-photo-field>
    <label for="{{ $name }}">{{ $label }}</label>

    @if ($current)
        <div>
            <img src="{{ Storage::disk('public')->url($current) }}" alt="登録済みの{{ $label }}" width="120">
            <label>
                <input type="checkbox" name="remove_{{ $name }}" value="1" @checked(old("remove_{$name}"))>
                × この写真を削除する
            </label>
        </div>
    @endif

    <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/jpeg,image/png" data-photo-input>
    <span data-photo-name></span>
    <button type="button" data-photo-clear hidden aria-label="選択した写真を解除">×</button>

    @error($name)
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    <dialog data-photo-dialog>
        <p>{{ $label }}の確認</p>
        <img data-photo-preview alt="選択した{{ $label }}" width="240">
        <div>
            <button type="button" data-photo-confirm>登録</button>
            <button type="button" data-photo-reselect>再選択</button>
            <button type="button" data-photo-cancel aria-label="閉じる">X</button>
        </div>
    </dialog>
</div>
