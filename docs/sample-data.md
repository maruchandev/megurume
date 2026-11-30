# サンプルデータの作成とリセット

サンプルは各自が必要なときに作成します。通常の起動ではサンプルを追加しません。`php artisan db:seed` は管理者adminだけを準備します。以下はVS CodeのDev Container内で実行します。

```bash
cd /workspace/backend
```

## よく使う3つの操作

| やりたいこと | コマンド |
| --- | --- |
| サンプルを初めて作る | `php artisan sample:setup` |
| 管理者以外を消してサンプルを作り直す | `php artisan sample:setup --reset --yes` |
| 管理者だけ残してリセットする | `php artisan sample:reset --yes` |

**リセットは管理者adminを残し、それ以外のユーザー・店舗・領収書などを、手入力分も含めて削除します。** 管理者の内部ID・パスワード・プロフィールは維持します。 `--yes` を省くと、削除前に確認が出ます。local・testing環境でのみ実行できます。

セットアップはMigrationの実行と、店舗画像用の公開リンク作成も行います。Docker・依存ライブラリなどの初回準備は[README](../README.md)の手順を先に済ませてください。

## パターンを選ぶ

```bash
php artisan sample:setup --pattern=basic
php artisan sample:setup --pattern=demo
php artisan sample:setup --pattern=many
php artisan sample:setup --pattern=deleted
```

| パターン | ユーザー総数 | 店舗総数 | 用途 |
| --- | --- | --- | --- |
| basic | 3名 | 1件 | 従来のシステムテスト手順を最初から試す。口コミ・領収書等は未登録 |
| demo（省略時） | 16名 | 8件 | 画面や状態の確認。領収書24件、口コミ、お気に入り、おすすめを登録 |
| many | 50名 | 100件 | 一覧・検索・並び替え・ページ分割の確認。領収書300件 |
| deleted | 16名 | 8件 | demoに加え、ユーザー・店舗・口コミをそれぞれ1件ずつ論理削除した状態 |

どのパターンもジャンル12件を登録します。件数には管理者・初回登録前・論理削除分も含みます。パターンを切り替える場合は `--reset --yes` を付けます。

```bash
# 現在のデータを削除し、大量データに切り替える
php artisan sample:setup --pattern=many --reset --yes
```

管理者admin以外の既存業務データがある状態では、リセット指定なしのセットアップは追加・上書きをせず終了します。管理者1人だけなら、そのままセットアップできます。ジャンルだけ投入済みの場合も同様です。

## 件数や生成内容を変える

basic以外では、ユーザー3〜500名、店舗1〜1000件を指定できます。指定数は追加件数ではなく総数です。

```bash
php artisan sample:setup --users=20 --restaurants=30 --reset --yes
```

名前・住所・価格の組み合わせを変える場合は `--seed` に別の整数を指定します。同じseed・件数では、同じ生成内容を再現します。ただし、DBのID・パスワードのハッシュ・画像の保存先・実行日基準の日付は実行ごとに変わります。

```bash
php artisan sample:setup --seed=42 --reset --yes
```

demo・many・deletedでは、次の状態を用意します。件数を少なくした場合、すべての組み合わせが含まれるとは限りません。

- 管理者、通常社員、初回登録前の社員
- 健康ランチ対象・対象外、価格帯・ジャンル数の異なる店舗
- 店舗写真あり・なし、料理写真0枚・1枚・5枚
- 評価1〜5、通常・長文の口コミ、口コミ0件の店舗
- 未承認・承認・却下の領収書、却下理由、異なる利用日
- お気に入り、実行日のおすすめ

追加の店舗名は「サンプル店舗0001」以降です。画像は表示確認用の単色PNGで、実際の店舗写真や領収書ではありません。店舗・料理画像はpublic、領収書画像は非公開のlocalディスクへ保存します。画面や認証、領収書画像の表示処理を追加する機能ではありません。

## ログイン用の情報

社員だけを15人まで追加する場合は、次を実行します。管理者は人数に含めず、既存のユーザー・店舗・領収書は変更しません。再実行しても、在籍社員が15人以上いれば追加しません。

```bash
php artisan db:seed --class=EmployeeSampleSeeder
```

標準のdemoは、最初から社員15人・管理者1人の計16人を作成します。このSeederは、件数を少なく指定した環境などで不足分を追加するときに使います。追加する社員IDは空いているsample番号を使い、アプリのパスワードは1234です。番号が4の倍数の追加社員は初回登録前にします。標準構成を最初から作り直す場合は、sample:setup --reset --yesだけで再現できます。

| 用途 | 社員ID | 登録メールアドレス | アプリのパスワード |
| --- | --- | --- | --- |
| 通常社員 | syain1 | test01@maruchan.dev | 1234 |
| 初回登録前 | shokai | test02@maruchan.dev | 4321 |
| 管理者 | admin | test03@maruchan.dev | megurume-admin-! |
| 追加ユーザー | sample0001以降 | sample0001@example.com以降 | 1234 |

基本3アカウントには、用意された受信可能なテストメールアドレスを使用します。test04〜test30はサンプルに割り当てず、予備として残します。生成件数を増やしても追加ユーザーはexample.comのダミーアドレスを使います。

上表はメグルメのログイン情報です。メール受信用のパスワードは別で管理し、このリポジトリには保存しません。メール送信の設定・実装や、実際に届くことの確認は別途必要です。

以前の基本管理者kanri1（test03@maruchan.dev）は、SystemTestSeederの実行時にadminへ変更します。内部のユーザーIDと領収書の承認履歴は維持します。変更後にアプリで更新したパスワードを、Seederの再実行で初期値に戻すことはありません。

追加ユーザーは全員社員です。管理者はadminの1人だけとし、番号が4の倍数のユーザーは初回登録前です。氏名は生成したダミー、メールアドレスは `sample0001@example.com` の形式です。DBにはパスワードをハッシュ化して保存します。

deletedでは、通常社員のうち1名も削除状態になります。通常の件数では追加社員が対象ですが、`--users=3` の場合はsyain1が対象です。

## 今回の作業範囲と管理者の扱い

この段階で作るのは、テスト用DBの準備とサンプルの投入・リセットだけです。local・testingでのみ実行できる専用コマンド・Seederを使います。これらのコマンドがapp配下にあっても、業務画面やControllerの機能を実装するものではありません。

テスト用管理者はadminの1人です。サンプルリセットでは管理者のレコードを削除せず、ID・パスワード・プロフィールを残します。セットアップ完了時の基本アカウント案内はadminを先頭に表示します。

本番のユーザー一覧・削除制御は未実装です。「管理者を一覧の先頭にする」「管理者を削除できなくする」は、今後の本番実装に向けた方針として残します。Modelへの業務処理や、一覧の共通取得処理は、この段階では追加しません。

## リセットで消えるもの・残るもの

サンプルのリセットは、アプリ画面の削除とは別の開発用操作です。現在のusers・restaurants・reviewsは削除フラグの代わりに `deleted_at` で削除状態を持っています。

`sample:reset` はModelの論理削除を使わず、SQLのDELETEで削除します。deleted_atのある・なしにかかわらず、管理者adminを除く以下のデータを削除します。

- 管理者以外のユーザー、店舗、ジャンル、口コミ、お気に入り、領収書、今日のおすすめ
- パスワード再設定トークン、ログインセッション、APIトークン
- サンプル作成時に生成した画像（local・publicのsample-data配下）

管理者adminのアカウント、テーブル構造・Migration履歴・採番カウンター、サンプル専用フォルダ以外の手動アップロード画像、キャッシュ・ジョブは残します。**IDが1に戻ることを前提にせず、社員IDや店舗名でデータを確認してください。** ログインセッションも消すため、利用中の画面は再ログインが必要になります。

DBの削除・再投入はトランザクションで行います。再投入が失敗した場合は変更前のDBを残し、新しく生成した画像を片付けます。DB操作後の画像削除が失敗した場合は、エラーを表示します。

Dockerボリューム削除や `migrate:fresh` は、この手順では使いません。

## PC側のPowerShellから実行する場合

リポジトリの一番上のフォルダで、コマンドの前に `docker compose exec backend` を付けます。

```powershell
docker compose exec backend php artisan sample:setup
docker compose exec backend php artisan sample:setup --pattern=many --reset --yes
docker compose exec backend php artisan sample:reset --yes
```

参考：[Laravelのコマンド作成](https://laravel.com/docs/12.x/artisan)、[StorageのAPI](https://api.laravel.com/docs/12.x/Illuminate/Support/Facades/Storage.html)
