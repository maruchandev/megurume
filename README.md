# メグルメ 開発環境

Laravel 12（Blade）とMySQLを使う開発環境です。**GitHub Desktopでクローンし、VS Codeで「Reopen in Container」を選ぶと環境を自動準備して開きます。ターミナルでの初期設定は基本的に不要です。**

現在は**テスト・開発環境の準備段階**です。Docker、DB構造、サンプルデータ、投入・リセット用コマンド、開発ドキュメントを整備しています。業務画面・Controller・認証フロー・ユーザーの削除制御・領収書承認などの本番機能は未実装です。

作業を始める前に、次の資料を確認してください。

- [開発ルール](docs/development-policy.md)：mainへの直接Push禁止、ブランチ、PR、承認、DB更新、動作確認
- [コーディング規約](docs/coding-standards.md)：命名、書式、処理の置き場所、Bladeや入力処理の書き方、PHPの整形
- [実装メモ・仕様の確認事項](docs/implementation-notes.md)：Laravelでの注意点、設計書で管理する内容、未確定の仕様

## 最初に一度だけ入れるもの

- [GitHub Desktop](https://desktop.github.com/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Visual Studio Code](https://code.visualstudio.com/)
- VS Code拡張機能 **Dev Containers**（Microsoft / `ms-vscode-remote.remote-containers`）

Docker Desktopを起動しておきます。

## クローンから起動まで

1. GitHub Desktopにサインインします。
2. **File → Clone repository...** を選び、URLに次を入力してCloneします。

   ```text
   https://github.com/maruchandev/megurume.git
   ```

3. GitHub Desktopの **Open in Visual Studio Code** を押します。
4. VS Codeに「Reopen in Container」と表示されたら選びます。表示されない場合は、`F1`または`Ctrl+Shift+P`を押して **Dev Containers: Reopen in Container** を選びます。
5. 初回はコンテナ作成とLaravelの準備に数分かかります。ブラウザーで`http://localhost:8000`を開きます。ブラウザーは自動起動しない設定です。

初回準備ではMigrationの実行とテスト用管理者adminの作成まで行います。店舗や領収書などのサンプルは自動投入しません。コンテナを再構築しても、設定済みのアプリキーと管理者は維持します。

通常はここまでです。以後はGitHub Desktopからリポジトリを開き、VS Codeの案内に従ってコンテナで開きます。コンテナ停止時はVS Codeを閉じるか、コマンドパレットから **Dev Containers: Reopen Folder Locally** を選びます。

## 開くURL

- Laravel：<http://localhost:8000>
- MySQL：コンテナ内では`db:3306`、ホストからは`localhost:3306`


## 普段の作業

- 画面は`backend/resources/views`のBladeを編集します。
- アプリのコードは`backend`フォルダーにあります。
- DBデータはDockerボリュームに保存され、通常の停止では消えません。
- GitHub Desktopで変更を確認し、Commit、Pushします。

VS Code内のターミナルを使う場合も、すでにコンテナ内です。`backend`のartisanなどをホスト側へインストールする必要はありません。

## DBの作成・更新（基本設計書 v4.1）

最新のコードを取得した後、Dev Container内のターミナルで実行します。

```bash
cd /workspace/backend
php artisan migrate
```

これでユーザー・店舗・ジャンル・口コミ・お気に入り・領収書・今日のおすすめ・パスワード再設定の8テーブルを作成／更新します。Laravelが使うセッション・キャッシュ等のテーブルも維持します。マイグレーションの実行状況は `php artisan migrate:status` で確認できます。

開発環境の土台には管理者adminを1人残し、店舗・領収書などのサンプルは必要なときに投入します。通常の `php artisan db:seed` では管理者だけを準備します。

## サンプルデータをすぐ用意する

Dev Container内で、次のコマンドを使います。セットアップ時はMigrationも実行します。

```bash
cd /workspace/backend

# サンプル作成（社員15名＋管理者1名・店舗8件・領収書24件など）
php artisan sample:setup

# 管理者を残し、ほかの業務データを消してサンプルを作り直す
php artisan sample:setup --reset --yes

# 管理者だけ残してリセットする
php artisan sample:reset --yes
```

**リセットでは管理者adminを残し、ほかの業務データは手入力分も含めて削除します。** 管理者の内部ID・パスワードは維持し、ほかの削除済みデータも物理削除します。テーブルとMigration履歴は残します。local・testing環境でのみ実行できます。

| パターン | 指定方法 | 内容 |
| --- | --- | --- |
| 最小構成 | `--pattern=basic` | 従来のシステムテスト用。ユーザー3名・店舗1件 |
| 各種状態 | `--pattern=demo`（省略可） | 社員15名＋管理者1名・店舗8件。写真、口コミ、承認・却下など |
| 大量データ | `--pattern=many` | ユーザー50名・店舗100件。検索・ページ分割の確認 |
| 削除済みあり | `--pattern=deleted` | demoに論理削除済みユーザー・店舗・口コミを含める |

件数は `--users=20 --restaurants=30`、名前・住所・価格の生成内容は `--seed=42` で変えられます。パターン切り替え時は `--reset --yes` を付けます。

基本アカウントは `syain1 / 1234`（通常社員）、`shokai / 4321`（初回登録前）、`admin / megurume-admin-!`（管理者）です。**データを作成しても、ログイン画面などの機能が実装されるわけではありません。**

テスト用管理者はadminの1人です。サンプルのリセットでは、このアカウントを残します。本番のユーザー削除制御と一覧の表示順は、実装開始後に対応する予定で、現時点では未実装です。

基本3アカウントのメールは順に `test01@maruchan.dev`・`test02@maruchan.dev`・`test03@maruchan.dev` を使います。残りのテストメールは予備とし、追加生成ユーザーにはexample.comのダミーアドレスを設定します。アプリのパスワードとメール受信用のパスワードは別です。

画像は表示確認用の仮画像です。詳しい組み合わせ、追加アカウント、削除対象、PC側からの実行方法は[サンプルデータの手順](docs/sample-data.md)を確認してください。

従来の `php artisan db:seed --class=SystemTestSeeder`（最小構成の不足分だけ追加）と `php artisan db:seed --class=GenreSeeder`（ジャンル12件のみ）も使えます。これらの再実行では変更済み・論理削除済みのデータを戻しません。最初からやり直す場合は `sample:setup --pattern=basic --reset --yes` を使います。

## 既存DBをv4.1に更新するときの注意

v4.1への変更では、画像を店舗写真1枚・料理写真5枚の保存パスとして扱い、ユーザーのパスワード列を `password` に揃えます。旧画像テーブルや旧パスワード再設定テーブルにデータがある場合、社員IDのないユーザーがある場合、店舗の第1ジャンルが未設定の場合は、変更前に停止します。既存データの移行方法を決めてから再実行してください。

このv4.1変更は自動ロールバックに対応していません。既存DBを更新する前にデータを含むSQLバックアップを取得し、元に戻す場合はそのバックアップを復元します。SQLバックアップには個人情報等が含まれる可能性があるため、Gitには登録しません。

## 管理者だけ残してDBをリセットする

管理者adminだけを残すデータ初期化には、Dev Container内で `php artisan sample:reset --yes` を使います。Dockerボリュームを削除する必要はありません。削除対象と残るものは[サンプルデータの手順](docs/sample-data.md#リセットで消えるもの残るもの)を確認してください。

## 開発環境の構成

- `.devcontainer/devcontainer.json`：VS Codeが使うコンテナ、拡張機能、自動セットアップ
- `compose.yaml`：PHP/Laravel、MySQLサービス
- `.devcontainer/post-create.sh`：初回のLaravel準備、アプリキー生成
- `backend/`：Laravel 12（Blade）

初回セットアップではLaravel 12を用意します。画面はBlade、認証はセッション方式で実装する前提です。`.env`、`vendor`、`node_modules`はGitに登録しません。

## うまく起動しない場合

- Docker Desktopが起動しているか確認します。
- `.devcontainer`または`compose.yaml`を変更した後は、コマンドパレットの **Dev Containers: Rebuild Container** を選びます。
- `8000`、`3306`番ポートを他アプリが使用中なら、ポート設定を変更します。
- 初回セットアップが途中で止まったときは、VS Codeの **表示 → 出力** を開き、出力先で **Dev Containers** を選んでエラーを確認します。
