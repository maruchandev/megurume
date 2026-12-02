<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RestaurantPhotos
{
    public const DISK = 'public';

    public const DIRECTORY = 'restaurants';

    // 設計書に形式・サイズの指定がないため、jpg・png・5MBまでとしている
    public const MIMES = 'jpg,jpeg,png';

    public const MAX_KILOBYTES = 5120;

    /**
     * 写真を保存し、DBに持たせる保存パスを返す。保存名は重複しないよう自動で付ける。
     */
    public function store(UploadedFile $file): string
    {
        return Storage::disk(self::DISK)->putFile(self::DIRECTORY, $file);
    }

    /**
     * 写真を削除する。削除に失敗してもDBの更新は戻せないため、記録だけ残す。
     *
     * @param  iterable<string|null>  $paths
     */
    public function delete(iterable $paths): void
    {
        foreach ($paths as $path) {
            if ($path === null || $path === '') {
                continue;
            }

            try {
                Storage::disk(self::DISK)->delete($path);
            } catch (Throwable $exception) {
                Log::warning('店舗写真を削除できませんでした。', ['path' => $path, 'error' => $exception->getMessage()]);
            }
        }
    }

    public function url(string $path): string
    {
        return Storage::disk(self::DISK)->url($path);
    }
}
