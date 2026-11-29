# メグルメ ER図（Mermaid版）

GitHubやNotionのMarkdownに貼ると、そのまま図として表示されます。

基本設計書 v4.1 のテーブル構成を基に、ジャンルは固定5列、画像は店舗写真1列・料理写真5列で管理します。

```mermaid
erDiagram
    genres {
        int id PK
        string name
        int display_order
    }

    users {
        int id PK
        string employee_id UK
        string username
        string full_name
        string full_name_kana
        string phone_number
        string email UK
        string password "ハッシュ化して保存"
        string role "admin / employee・初期値 employee"
        int failed_login_attempts "初期値 0"
        boolean is_initial_setup_completed "初期値 false"
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    restaurants {
        int id PK
        string name
        string address
        string phone_number
        string closed_days
        int price_min
        int price_max
        boolean is_healthy_lunch_eligible "初期値 false"
        int genre_id_1 FK "必須"
        int genre_id_2 FK "NULL可"
        int genre_id_3 FK "NULL可"
        int genre_id_4 FK "NULL可"
        int genre_id_5 FK "NULL可"
        string store_image "保存パス・NULL可・最大500文字"
        string food_image_1 "保存パス・NULL可・最大500文字"
        string food_image_2 "保存パス・NULL可・最大500文字"
        string food_image_3 "保存パス・NULL可・最大500文字"
        string food_image_4 "保存パス・NULL可・最大500文字"
        string food_image_5 "保存パス・NULL可・最大500文字"
        int created_by FK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    reviews {
        int id PK
        int restaurant_id FK
        int user_id FK
        int rating
        string comment
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    favorites {
        int user_id PK, FK
        int restaurant_id PK, FK
        datetime created_at
    }

    receipts {
        int id PK
        int user_id FK
        int restaurant_id FK
        int amount
        date receipt_date
        string image_key
        string status "pending / approved / rejected・初期値 pending"
        string rejection_comment "却下時必須・それ以外はNULL可"
        int reviewed_by FK "未処理時はNULL"
        datetime submitted_at
        datetime reviewed_at "未処理時はNULL"
    }

    daily_recommendations {
        int id PK
        int user_id FK
        int restaurant_id FK
        date recommendation_date
        int display_order
        datetime created_at
    }

    password_reset_tokens {
        string email PK "最大255文字・自動採番なし"
        string token "ハッシュ化して保存・最大255文字"
        timestamp created_at "NULL可"
    }

    genres ||..o{ restaurants : genre_id_1
    genres |o..o{ restaurants : genre_id_2
    genres |o..o{ restaurants : genre_id_3
    genres |o..o{ restaurants : genre_id_4
    genres |o..o{ restaurants : genre_id_5
    users ||..o{ restaurants : created_by
    users ||..o{ reviews : user_id
    restaurants ||..o{ reviews : restaurant_id
    users ||--o{ favorites : adds
    restaurants ||--o{ favorites : gets
    users ||..o{ receipts : user_id
    restaurants ||..o{ receipts : restaurant_id
    users |o..o{ receipts : reviewed_by
    users ||..o{ daily_recommendations : user_id
    restaurants ||..o{ daily_recommendations : restaurant_id
```

- `int` は基本設計書の `INT UNSIGNED` を表します。主キーと参照する外部キーの型は揃えます。
- ジャンルは1〜5件とし、同一店舗の5列内で同じジャンルを重複させません。`genre_id_1` は必須の外部キーで、店舗の主キーではありません。
- `failed_login_attempts` は必須・初期値0とし、主キーには含めません。
- `password_reset_tokens` はLaravel標準構成です。`email` で対象ユーザーを照合し、外部キー制約は設定しません。有効期限はLaravelの設定で管理します。
