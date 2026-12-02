<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * 画像のテスト用ファイルを作る。GD拡張がない環境でも動くよう、最小のPNG・JPEGを使う。
     */
    protected function fakeImage(string $name): File
    {
        $isPng = str_ends_with(strtolower($name), '.png');
        $content = $isPng
            ? 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
            : '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

        return UploadedFile::fake()->createWithContent($name, base64_decode($content));
    }
}
