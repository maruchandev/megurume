<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>店舗情報編集 | メグルメ</title>
</head>
<body>
    <x-header :user="$user" />

    <main>
        <a href="{{ route('restaurants.show', $restaurant) }}">戻る</a>
        <h1>店舗情報編集</h1>

        <form id="restaurant-form" method="POST" action="{{ route('restaurants.update', $restaurant) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('restaurants.form-fields')

            <button type="submit" data-open-dialog="update-dialog">完了</button>
        </form>

        <button type="button" data-open-dialog="delete-dialog">削除</button>

        <dialog id="update-dialog">
            <p>入力した内容で店舗情報を編集しますか？</p>
            <button type="submit" form="restaurant-form">編集する</button>
            <button type="button" data-close-dialog>キャンセル</button>
        </dialog>

        <dialog id="delete-dialog">
            <p>「{{ $restaurant->name }}」を削除しますか？</p>
            <form method="POST" action="{{ route('restaurants.destroy', $restaurant) }}">
                @csrf
                @method('DELETE')

                <button type="submit">削除する</button>
                <button type="button" data-close-dialog>キャンセル</button>
            </form>
        </dialog>
    </main>

    <x-form-scripts />
</body>
</html>
