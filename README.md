# メグルメ 開発環境

Laravel 12（Blade）とMySQLを使う開発環境です。**GitHub Desktopでクローンし、VS Codeで「Reopen in Container」を選ぶと環境を自動準備して開きます。ターミナルでの初期設定は基本的に不要です。**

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

開発用ユーザーが必要な場合は、続けて実行します。

```bash
php artisan db:seed
```

社員ID `DEV-0001`、メールアドレス `test@example.com`、パスワード `password` の開発用社員を作成します。繰り返し実行しても同じ社員IDのユーザーは追加しません。

v4.1への変更では、画像を店舗写真1枚・料理写真5枚の保存パスとして扱い、ユーザーのパスワード列を `password` に揃えます。旧画像テーブルや旧パスワード再設定テーブルにデータがある場合、社員IDのないユーザーがある場合、店舗の第1ジャンルが未設定の場合は、変更前に停止します。既存データの移行方法を決めてから再実行してください。

このv4.1変更は自動ロールバックに対応していません。既存DBを更新する前にデータを含むSQLバックアップを取得し、元に戻す場合はそのバックアップを復元します。SQLバックアップには個人情報等が含まれる可能性があるため、Gitには登録しません。

## DBデータを消して初期化する

通常は不要です。DBを完全にリセットする場合のみ、VS Codeのターミナルで次を実行します。

```bash
docker compose down -v
```

この操作は保存済みの開発DBデータを削除します。次にコンテナを開いた時にMySQLボリュームが再作成されます。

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
