<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 開発の土台には管理者1人だけを用意し、サンプルは個別に投入する。
        if (app()->environment(['local', 'testing'])) {
            $this->call(AdminSeeder::class);
        }
    }
}
