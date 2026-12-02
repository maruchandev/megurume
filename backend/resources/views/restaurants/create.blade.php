<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>店舗情報登録 | メグルメ</title>
</head>
<body>
    <x-header :user="$user" />

    <main>
        <a href="{{ route('restaurants.index') }}">戻る</a>
        <h1>店舗情報登録</h1>

        <form id="restaurant-form" method="POST" action="{{ route('restaurants.store') }}" enctype="multipart/form-data">
            @csrf

            @include('restaurants.form-fields')

            <button type="submit" data-open-dialog="confirm-dialog">登録</button>
        </form>

        <dialog id="confirm-dialog">
            <p>入力した内容で店舗情報を登録しますか？</p>
            <button type="submit" form="restaurant-form">登録する</button>
            <button type="button" data-close-dialog>キャンセル</button>
        </dialog>
    </main>

    <x-form-scripts />
</body>
</html>
