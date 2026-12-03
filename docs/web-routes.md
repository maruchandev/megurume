# メグルメの画面URLとルート名

2026年12月3日時点。Bladeのリンクやフォームには、以下のルート名を使います。「作業中」は機能ブランチの定義、「案」は担当間で調整する名前です。ルートを追加するときは、URL・名前・権限をこの表にも反映してください。

## 共通と認証

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/login` | `login` | ログイン画面 | main |
| POST | `/login` | `login.store` | ログイン処理 | main |
| POST | `/logout` | `logout` | ログイン済みユーザー | main |
| GET | `/` | `home` | 社員・管理者のホーム | main（確認用画面） |
| GET | `/initial-setup` | `initial-setup` | 初回登録未完了の社員 | main |
| PUT | `/initial-setup` | `initial-setup.update` | 初回登録未完了の社員 | main |
| GET | `/profile` | `profile.show` | 社員本人のマイページ | 案 |
| PATCH | `/profile` | `profile.update` | 社員本人のプロフィール更新 | 案 |
| PATCH | `/profile/password` | `profile.password.update` | 社員本人のパスワード変更 | 案 |
| GET | `/reset-password/{token}` | `password.reset` | メールから開く再設定画面 | 案 |
| POST | `/reset-password` | `password.update` | 有効な再設定情報による更新 | 案 |

## 店舗・口コミ・お気に入り

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/restaurants` | `restaurants.index` | 一覧・検索・絞り込み | 作業中 |
| GET | `/restaurants/create` | `restaurants.create` | 社員の店舗登録フォーム | 作業中 |
| POST | `/restaurants` | `restaurants.store` | 社員の店舗登録 | 作業中 |
| GET | `/restaurants/{restaurant}` | `restaurants.show` | 店舗詳細 | 作業中 |
| GET | `/restaurants/{restaurant}/edit` | `restaurants.edit` | 店舗の編集画面 | 作業中 |
| PUT | `/restaurants/{restaurant}` | `restaurants.update` | 店舗の更新 | 作業中 |
| DELETE | `/restaurants/{restaurant}` | `restaurants.destroy` | 店舗の削除 | 作業中 |
| POST | `/restaurants/{restaurant}/favorite` | `restaurants.favorite.store` | 社員本人のお気に入り登録 | 作業中 |
| DELETE | `/restaurants/{restaurant}/favorite` | `restaurants.favorite.destroy` | 社員本人のお気に入り解除 | 作業中 |
| POST | `/restaurants/{restaurant}/reviews` | `restaurants.reviews.store` | 社員の口コミ投稿 | 案 |
| PATCH | `/restaurants/{restaurant}/reviews/{review}` | `restaurants.reviews.update` | 投稿者本人の口コミ編集 | 案 |
| DELETE | `/restaurants/{restaurant}/reviews/{review}` | `restaurants.reviews.destroy` | 投稿者本人・管理者の口コミ削除 | 案 |

店舗の作業ブランチには社員専用グループ内にあるルートがあります。管理者の店舗詳細と編集・削除への接続は、共通ルートを使うか管理者ルートを設けるかを担当間で決めてください。設計上、他社員の店舗を操作できるのは管理者で、健康ランチ対象設定も管理者専用です。

## 社員の領収書

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/receipts` | `receipts.index` | 本人の提出一覧 | 案 |
| GET | `/receipts/create` | `receipts.create` | 提出フォーム | 案 |
| POST | `/receipts` | `receipts.store` | 新規提出 | 案 |
| GET | `/receipts/{receipt}` | `receipts.show` | 本人の提出詳細 | 案 |
| GET | `/receipts/{receipt}/image` | `receipts.image` | 本人の領収書画像 | 案 |

店舗詳細から提出フォームを開く場合は、店舗を初期選択するため `/receipts/create?restaurant_id=…` を使う案です。提出時にも店舗が健康ランチ対象かを確認します。

## 管理者

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/admin/users` | `admin.users.index` | ユーザー一覧 | 案 |
| POST | `/admin/users` | `admin.users.store` | ユーザー登録 | 案 |
| GET | `/admin/users/{user}` | `admin.users.show` | ユーザー参照 | 案 |
| PATCH | `/admin/users/{user}` | `admin.users.update` | ユーザー編集 | 案 |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` | ユーザー削除 | 案 |
| POST | `/admin/users/{user}/password-reset` | `admin.users.password-reset.store` | 再設定メール送信 | 案 |
| GET | `/admin/receipts` | `admin.receipts.index` | 全社員の領収書一覧 | 作業中 |
| GET | `/admin/receipts/{receipt}` | `admin.receipts.show` | 領収書詳細 | 作業中 |
| GET | `/admin/receipts/{receipt}/image` | `admin.receipts.image` | 領収書画像 | 作業中 |
| POST | `/admin/receipts/{receipt}/approve` | `admin.receipts.approve` | 承認 | 作業中 |
| POST | `/admin/receipts/{receipt}/reject` | `admin.receipts.reject` | 却下 | 作業中 |

## 共通ヘッダーの接続

- 社員は `profile.show` と `receipts.index`、管理者は `admin.users.index` と `admin.receipts.index` を使います。未登録のルートはヘッダーで準備中として表示されます。
- 各画面は `<x-layouts.app title="画面名">…</x-layouts.app>` で共通レイアウトを使えます。開発環境ではレイアウトが Tailwind Play CDN を読み込みます。
- 画面遷移と保存処理の権限はルート・コントローラ側で確認します。ルートを追加したら `php artisan route:list --except-vendor` で名前とメソッドを確認できます。
