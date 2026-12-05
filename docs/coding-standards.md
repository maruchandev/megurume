# メグルメ コーディング規約

更新日：2026年11月30日

Laravel・Bladeのコードを、誰が読んでも同じ場所で処理を探せるようにするための規約です。新しく作るコードと、今回変更する部分に適用します。関係のない既存ファイルをまとめて書き換える必要はありません。

ブランチやmainへの取り込み方は[開発ルール](development-policy.md)、実装時の注意点と仕様の確認事項は[実装メモ](implementation-notes.md)を確認してください。以下のパスはリポジトリの一番上のフォルダを基準にしています。

## 1 書式と名前の付け方

### 書式

| 項目 | ルール |
| --- | --- |
| 文字コード | UTF-8を使います。 |
| 改行 | LFを使い、ファイル末尾に改行を入れます。 |
| インデント | PHP・Blade・JavaScript・CSSは半角スペース4つ。タブは使いません。 |
| YAML | 基本は半角スペース2つ。既存のcompose.yamlは4つに合わせます。 |
| PHPの整形 | Laravel Pintの標準設定に合わせます。実行方法は後述します。 |
| コメント | 処理の理由や設計上の制約を日本語で書きます。コードを読めば分かる説明は繰り返しません。 |

backend/.editorconfigに、文字コード・改行・インデントの基本設定があります。PHPの括弧位置や空白は手作業で悩まず、Pintでそろえます。Blade・JavaScript・CSSも、既存の共通部品と書式に合わせてください。

### 名前

| 対象 | ルール | 例 |
| --- | --- | --- |
| Model | 単数形。単語の先頭を大文字にする | User、Restaurant、Receipt |
| Controller | 対象名にControllerを付ける | RestaurantController |
| Form Request | 操作と対象が分かる名前にする | StoreRestaurantRequest、UpdateRestaurantRequest |
| PHPの変数・メソッド | 先頭は小文字。2語目以降の先頭を大文字にする | $restaurantId、$isAdmin、getAverageRating |
| 定数 | 大文字。単語をアンダースコアでつなぐ | MAX_FOOD_IMAGES |
| DBのテーブル | 複数形・小文字。単語をアンダースコアでつなぐ | restaurants、daily_recommendations |
| DBの列・フォームのname | 設計書の列名に合わせる | employee_id、restaurant_id、receipt_date |
| Bladeのフォルダ | 機能ごとに分ける | restaurants、admin/users |
| Bladeのファイル | 小文字。複数の単語はハイフンでつなぐ | index.blade.php、confirm-modal.blade.php |
| ルート名 | 機能と操作をドットでつなぐ | restaurants.index、admin.users.index |
| URL | 小文字。単語をハイフンでつなぐ | /restaurants、/admin/users |

例として、PHPの変数は$employeeId、DBの列はemployee_idです。Modelの列へアクセスする$user->employee_idは、DBの名前のまま使います。既存のDB列名を規約に合わせるために変更しないでください。

確認用パスワードのpassword_confirmationや検索条件など、DBに保存しない入力項目は、用途が分かる名前にします。

Laravelの標準機能が参照するloginなどのルート名は、その機能の動作に合わせます。名前を変える場合は、ログイン画面への移動先なども合わせて設定します。

## 2 処理を書く場所

| 書く場所 | ここに書くもの | ここに書かないもの |
| --- | --- | --- |
| backend/routes/web.php | URL・HTTPメソッド・呼び出すController・ルート名 | 長い登録処理や、画面のHTML |
| backend/app/Http/Controllers | 情報の取得、保存処理の呼び出し、表示先や移動先の指定 | 画面全体のHTML |
| backend/app/Http/Requests | 必須項目・形式・文字数・重複などの入力チェック | 画面表示のHTML |
| backend/app/Http/Middleware、backend/app/Policies | ログイン状態や、対象データを操作できる人の確認。必要なものを実装時に追加します。 | 画面全体のHTML |
| backend/app/Models | DBの読み書き、データ同士のつながり、日付や真偽値の扱い | 画面全体のHTML |
| backend/resources/views | Bladeでの画面表示、フォーム、入力エラーの表示 | DB検索・保存処理 |
| backend/resources/css/app.css | 共通の見た目 | PHPの処理 |
| backend/resources/js | ポップアップや画像プレビューなど、画面内の動き | サーバー側で必要な権限判定 |

PHPのクラスは原則1ファイルに1つ置き、クラス名とファイル名を合わせます。新しいメソッドには、引数と戻り値の型を記載します。Laravelの既存メソッドを上書きする場合は、その定義に合わせます。

権限の確認方法はMiddlewareやPolicyにまとめ、各Controllerで異なる判定を作らないようにします。具体的に誰が何を操作できるかは、設計書に従います。

Controllerの処理名は、一覧index、登録画面create、登録store、詳細show、編集画面edit、更新update、削除destroyを基本とします。承認・却下などは、approve・rejectのように操作が分かる名前にします。

複数の画面で使う処理や部品は共通化します。ただし、最初から多数のクラスに分割せず、まずはRoute・Controller・Form Request・Model・Bladeの役割を守って作ります。

## 3 Bladeと画面の書き方

画面の配色、余白、Tailwindと共通部品の使い方は[案AのUIガイド](ui-design.md)に従います。

### 共通部品を使う

ヘッダー、画面の枠、入力エラー、完了メッセージ、確認ポップアップは共通部品を使います。同じHTMLを各画面へコピーして増やさないようにします。

機能ごとの表示部品は別のBladeファイルに分けます。部品へ渡すデータ名・部品名・ルート名は統一します。

### データの表示

店舗名や口コミなど、入力された文字列は通常の二重波括弧で表示します。HTMLとしてそのまま出力する書き方は、入力された文字列には使いません。

```blade
{{ $restaurant->name }}
```

### フォーム

- 登録・更新・削除をGETのURLアクセスだけで実行しません。
- POSTのフォームには@csrfを入れます。これは他サイトからの不正な送信を防ぐための仕組みです。
- 更新には@method('PUT')または@method('PATCH')、削除には@method('DELETE')を使い、Routeの定義と合わせます。
- 入力エラー時は、パスワード以外の入力内容を必要に応じてold()で戻します。
- リンクや送信先は、URLを直接書くよりroute()で名前付きルートを指定します。
- 写真を送信するフォームにはenctype="multipart/form-data"を指定します。

入力フォーム内の例です。

```blade
@csrf

<label for="name">店舗名</label>
<input id="name" name="name" value="{{ old('name') }}">

@error('name')
    <p>{{ $message }}</p>
@enderror
```

JavaScriptで表示を切り替える場合も、保存前の入力チェックや権限判定はPHP側で行います。

## 4 入力とDB操作の書き方

登録・更新の入力チェックは、基本的にForm Requestへまとめます。必須項目・形式・文字数・重複の具体的な条件は、設計書に従います。

$request->all()をそのままModelのcreateやupdateへ渡さず、validated()で確認した項目から保存内容を作ります。登録者IDや権限、承認状態などは、許可された操作とログイン中のユーザーからサーバー側で設定します。

DBの読み書きにはModelまたはQuery Builderを使います。入力値を文字列連結してSQLへ埋め込みません。複数の更新をまとめて成功させる必要がある場合は、DB::transactionを使います。

パスワードは平文で保存せず、既存Userのハッシュ化設定やLaravelのHashを利用します。環境ごとの設定は.envで管理し、コードにパスワードやキーを直接書きません。

予想していない例外をまとめて捕まえ、成功メッセージだけを表示する書き方はしません。ログにパスワードや再設定トークンなどの秘密情報を残しません。

## 5 PHPの整形

PintはPHPの空白や改行などをそろえるツールです。Dev Container内で実行します。例は既存のUser.phpです。実際には、自分が変更したPHPファイルを指定してください。

```bash
cd /workspace/backend

# 書式をそろえる
./vendor/bin/pint app/Models/User.php

# 書式を変更せず、規約に合っているか確認する
./vendor/bin/pint --test app/Models/User.php
```

関係のないファイルまでまとめて整形しないようにします。Pintでの整形は、画面の動作確認やテストの代わりにはなりません。

自動テストとPR前の確認は[開発ルール](development-policy.md#5-動作確認と自動テスト)を参照してください。

## 参考資料

- [Laravel Pint](https://laravel.com/docs/12.x/pint)
- [Blade](https://laravel.com/docs/12.x/blade)
- [入力チェック](https://laravel.com/docs/12.x/validation)
- [ルーティング](https://laravel.com/docs/12.x/routing)
