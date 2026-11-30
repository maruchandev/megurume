<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SystemTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('システムテスト用データはlocalまたはtesting環境でのみ登録できます。');
        }

        DB::transaction(function () {
            $this->call(GenreSeeder::class);

            $this->call(AdminSeeder::class);

            $users = [
                [
                    'employee_id' => 'syain1',
                    'username' => 'syain1',
                    'full_name' => '山田 一郎',
                    'full_name_kana' => 'ヤマダイチロウ',
                    'phone_number' => '000-0000-0000',
                    'email' => 'test01@maruchan.dev',
                    'password' => '1234',
                    'role' => 'employee',
                    'is_initial_setup_completed' => true,
                ],
                [
                    'employee_id' => 'shokai',
                    'username' => null,
                    'full_name' => '佐藤 太郎',
                    'full_name_kana' => null,
                    'phone_number' => null,
                    'email' => 'test02@maruchan.dev',
                    'password' => '4321',
                    'role' => 'employee',
                    'is_initial_setup_completed' => false,
                ],
            ];

            foreach ($users as $user) {
                // 再実行しても、テスト中に変更した情報や削除状態を上書きしない。
                if (DB::table('users')->where('employee_id', $user['employee_id'])->exists()) {
                    continue;
                }

                $user['password'] = Hash::make($user['password']);
                $user['failed_login_attempts'] = 0;
                $user['created_at'] = now();
                $user['updated_at'] = now();

                DB::table('users')->insert($user);
            }

            $employeeId = DB::table('users')->where('employee_id', 'syain1')->value('id');

            if (! DB::table('restaurants')->where('name', 'karakara')->where('created_by', $employeeId)->exists()) {
                DB::table('restaurants')->insert([
                    'name' => 'karakara',
                    'address' => '福岡県福岡市東区松香台２丁目３−１',
                    'phone_number' => null,
                    'closed_days' => '木',
                    'price_min' => 1,
                    'price_max' => 1000,
                    'is_healthy_lunch_eligible' => true,
                    'created_by' => $employeeId,
                    'genre_id_1' => DB::table('genres')->where('name', '肉料理')->value('id'),
                    'genre_id_2' => DB::table('genres')->where('name', '揚げ物')->value('id'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
