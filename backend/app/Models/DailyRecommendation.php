<?php

namespace App\Models;

use Database\Factories\DailyRecommendationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class DailyRecommendation extends Model
{
    /** @use HasFactory<DailyRecommendationFactory> */
    use HasFactory;

    public const MAX_PER_DAY = 3;

    // 更新日時の列はない
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'restaurant_id',
        'recommendation_date',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommendation_date' => 'date',
            'display_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Restaurant, $this>
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    /**
     * ユーザーの今日のおすすめを返す。まだなければ、健康ランチ手当対象の店舗から作る。
     *
     * 日付の切り替えは日本時間で行う（アプリのタイムゾーン設定はUTCのため）。
     * 作成後に店舗が削除された場合、その店舗は返さない。
     *
     * @return Collection<int, DailyRecommendation>
     */
    public static function todayFor(User $user): Collection
    {
        $date = now('Asia/Tokyo')->toDateString();

        if (! static::where('user_id', $user->id)->where('recommendation_date', $date)->exists()) {
            $rows = Restaurant::where('is_healthy_lunch_eligible', true)
                ->inRandomOrder()
                ->limit(self::MAX_PER_DAY)
                ->pluck('id')
                ->values()
                ->map(fn (int $restaurantId, int $index): array => [
                    'user_id' => $user->id,
                    'restaurant_id' => $restaurantId,
                    'recommendation_date' => $date,
                    'display_order' => $index + 1,
                    'created_at' => now(),
                ])
                ->all();

            // 同時に開かれても、同じユーザー・日付・順位の重複は一意制約で無視する
            static::insertOrIgnore($rows);
        }

        return static::with(['restaurant' => fn ($query) => $query->withAvg('reviews', 'rating')])
            ->where('user_id', $user->id)
            ->where('recommendation_date', $date)
            ->orderBy('display_order')
            ->get()
            ->filter(fn (DailyRecommendation $recommendation): bool => $recommendation->restaurant !== null
                && ! $recommendation->restaurant->trashed())
            ->values();
    }
}
