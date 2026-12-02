<?php

namespace App\Models;

use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory, SoftDeletes;

    // ジャンルは genre_id_1〜5 の固定列、料理写真は food_image_1〜5 の固定列で持つ
    public const MAX_GENRES = 5;

    public const MAX_FOOD_IMAGES = 5;

    // 一覧の価格帯で選べる金額（円）
    public const PRICE_OPTIONS = [500, 1000, 1500, 2000, 2500, 3000, 4000, 5000];

    // ホーム画面で一度に表示する店舗数
    public const PER_PAGE = 30;

    /**
     * 登録者(created_by)は、ログイン中のユーザーからサーバー側で設定する。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'address',
        'closed_days',
        'price_min',
        'price_max',
        'is_healthy_lunch_eligible',
        'phone_number',
        'genre_id_1',
        'genre_id_2',
        'genre_id_3',
        'genre_id_4',
        'genre_id_5',
        'store_image',
        'food_image_1',
        'food_image_2',
        'food_image_3',
        'food_image_4',
        'food_image_5',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_min' => 'integer',
            'price_max' => 'integer',
            'is_healthy_lunch_eligible' => 'boolean',
        ];
    }

    /**
     * 写真を保存する列。店舗写真と料理写真1〜5。
     *
     * @return list<string>
     */
    public static function photoColumns(): array
    {
        return ['store_image', ...array_map(fn (int $number): string => "food_image_{$number}", range(1, self::MAX_FOOD_IMAGES))];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Favorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    /**
     * 設定されているジャンルIDを、ジャンル1から順に返す。空の枠は含めない。
     *
     * @return list<int>
     */
    public function genreIds(): array
    {
        return collect(range(1, self::MAX_GENRES))
            ->map(fn (int $number): ?int => $this->{"genre_id_{$number}"})
            ->filter()
            ->values()
            ->all();
    }

    /**
     * 設定されているジャンルを、ジャンル1から順に返す。
     *
     * @return Collection<int, Genre>
     */
    public function genres(): Collection
    {
        $ids = collect($this->genreIds());
        $genres = Genre::whereIn('id', $ids)->get()->keyBy('id');

        return $ids->map(fn (int $id): ?Genre => $genres->get($id))->filter()->values();
    }

    /**
     * 登録されている料理写真のパスを、1から順に返す。
     *
     * @return Collection<int, string>
     */
    public function foodImages(): Collection
    {
        return collect(range(1, self::MAX_FOOD_IMAGES))
            ->map(fn (int $number): ?string => $this->{"food_image_{$number}"})
            ->filter()
            ->values();
    }
}
