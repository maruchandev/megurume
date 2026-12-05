<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 領収書画像の保存先と表示。
 *
 * 領収書は公開URLを持たせず、非公開ディスクに保存する。
 * receipts.image_keyには、このディスク内のパス（例：receipts/xxxx.jpg）だけを入れる。
 */
class ReceiptImages
{
    public const DISK = 'local';

    public const DIRECTORY = 'receipts';

    public static function exists(?string $imageKey): bool
    {
        return $imageKey !== null && $imageKey !== '' && Storage::disk(self::DISK)->exists($imageKey);
    }

    /**
     * 画像をそのまま返す。呼び出し側で閲覧権限を確認してから使う。
     */
    public static function response(string $imageKey): StreamedResponse
    {
        return Storage::disk(self::DISK)->response($imageKey, null, [
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
