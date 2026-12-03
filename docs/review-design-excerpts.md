# AIレビュー用 設計抜粋

出典：基本設計書 v5.0。確定した仕様変更があれば、このファイルもあわせて更新する。

## テーブル定義の要点

### users
- role は admin（管理者）/ employee（社員）。初期値は employee
- password はハッシュ化して保存する
- failed_login_attempts（連続ログイン失敗回数、初期値0）
- is_initial_setup_completed（初回登録が完了しているか。初期値0=未完了）
- deleted_at による論理削除

### restaurants
- created_by は登録したユーザーのID
- ジャンルは genre_id_1（必須）〜 genre_id_5（任意）の固定列
- 店舗画像は store_image の1枠、料理画像は food_image_1〜food_image_5 の固定列
- is_healthy_lunch_eligible が健康ランチ手当の対象フラグ
- price_min / price_max が価格帯
- created_at / updated_at / deleted_at（論理削除）を持つ

### genres
- 列は id / name / display_order のみ。created_at・updated_at はない

### reviews（口コミ）
- restaurant_id は restaurants.id、user_id は users.id を参照
- rating は1〜5
- created_at / updated_at / deleted_at（論理削除）を持つ

### favorites（お気に入り）
- 主キーは user_id と restaurant_id の複合主キー（単独の id 列はない）
- 日時列は created_at のみ

### daily_recommendations（今日のおすすめ）
- user_id / restaurant_id / recommendation_date / display_order / created_at（生成日時）
- 同一ユーザー・同一日で、店舗と表示順は重複不可
- updated_at はない

### receipts（領収書）
- user_id は users.id、restaurant_id は restaurants.id を参照
- amount（金額）、receipt_date（利用日）、image_key（画像の保存キー）
- status は pending（未承認、初期値）/ approved（承認）/ rejected（却下）
- rejection_comment は却下時に入力必須、それ以外はNULL
- 提出日時は submitted_at。created_at・updated_at はない
- reviewed_by / reviewed_at は承認・却下の処理者と日時。未処理時はNULL

## 権限と状態の要点
- 店舗の編集・削除は、登録者本人と管理者だけが行える
- 口コミの編集は投稿者本人、削除は投稿者本人と管理者が行える
- 領収書の提出は健康ランチ手当の対象店舗に限る。承認・却下は管理者だけが行える
- 初期登録が未完了の社員は、業務機能を利用できない
- 削除済みの店舗・口コミの投稿者は別名で表示し、領収書の氏名は保持する
