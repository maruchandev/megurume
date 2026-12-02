{{-- 店舗情報登録・編集で共通の入力欄。$restaurant があるときは編集画面 --}}
@php
    $restaurant ??= null;
    $selectedGenreIds ??= [];
    // 不正な送信で配列以外が入力値として戻ってきても、画面の表示が止まらないようにする
    $checkedGenreIds = old('genres', $selectedGenreIds);
    $checkedGenreIds = is_array($checkedGenreIds) ? array_map('intval', $checkedGenreIds) : [];
@endphp

@if ($errors->any())
    <ul role="alert">
        @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif

<label for="name">店舗名（必須）</label>
<input type="text" id="name" name="name" value="{{ old('name', $restaurant?->name) }}" maxlength="150">

<label for="address">住所（必須）</label>
<input type="text" id="address" name="address" value="{{ old('address', $restaurant?->address) }}" maxlength="255">

<label for="phone_number">電話番号</label>
<input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $restaurant?->phone_number) }}" maxlength="20">

<label for="closed_days">店休日</label>
<input type="text" id="closed_days" name="closed_days" value="{{ old('closed_days', $restaurant?->closed_days) }}" maxlength="100">

<fieldset>
    <legend>価格帯</legend>
    <label for="price_min">最低値（円）</label>
    <input type="number" id="price_min" name="price_min" value="{{ old('price_min', $restaurant?->price_min) }}" min="0" max="1000000">
    <label for="price_max">最大値（円）</label>
    <input type="number" id="price_max" name="price_max" value="{{ old('price_max', $restaurant?->price_max) }}" min="0" max="1000000">
</fieldset>

<fieldset>
    <legend>ジャンル（必須・{{ \App\Models\Restaurant::MAX_GENRES }}つまで）</legend>
    @foreach ($genres as $genre)
        <label>
            <input type="checkbox" name="genres[]" value="{{ $genre->id }}" @checked(in_array($genre->id, $checkedGenreIds, true))>
            {{ $genre->name }}
        </label>
    @endforeach
</fieldset>

<x-photo-field name="store_image" label="店舗写真" :current="$restaurant?->store_image" />

@foreach (range(1, \App\Models\Restaurant::MAX_FOOD_IMAGES) as $number)
    <x-photo-field :name="'food_image_'.$number" :label="'料理写真'.$number" :current="$restaurant?->{'food_image_'.$number}" />
@endforeach
