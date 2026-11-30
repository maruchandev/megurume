<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $genres = [
            '肉料理',
            '揚げ物',
            '寿司',
            '海鮮',
            'カレー',
            'ラーメン',
            'うどん・そば',
            '定食・丼もの',
            'ファストフード',
            '中華',
            'スイーツ',
            'その他',
        ];

        foreach ($genres as $index => $name) {
            if (! DB::table('genres')->where('name', $name)->exists()) {
                DB::table('genres')->insert([
                    'name' => $name,
                    'display_order' => $index + 1,
                ]);
            }
        }
    }
}
