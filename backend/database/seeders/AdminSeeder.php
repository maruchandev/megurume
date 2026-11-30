<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('開発用管理者はlocal・testing環境でのみ準備できます。');
        }

        DB::transaction(function () {
            $admin = DB::table('users')->where('employee_id', 'admin')->first();
            if (! $admin) {
                $legacy = DB::table('users')->where('employee_id', 'kanri1')
                    ->where('email', 'test03@maruchan.dev')->where('role', 'admin')->first();
                if ($legacy) {
                    DB::table('users')->where('id', $legacy->id)->update([
                        'employee_id' => 'admin',
                        'password' => Hash::make('megurume-admin-!'),
                        'failed_login_attempts' => 0,
                        'updated_at' => now(),
                    ]);
                    $admin = DB::table('users')->find($legacy->id);
                }
            }

            if ($admin) {
                // 管理者のパスワードや内部IDはリセットでも変更しない。
                if ($admin->role !== 'admin' || $admin->deleted_at !== null || ! $admin->is_initial_setup_completed) {
                    DB::table('users')->where('id', $admin->id)->update([
                        'role' => 'admin', 'deleted_at' => null,
                        'is_initial_setup_completed' => true, 'updated_at' => now(),
                    ]);
                }

                return;
            }

            DB::table('users')->insert([
                'employee_id' => 'admin', 'username' => '管理者', 'full_name' => '管理者 テスト',
                'full_name_kana' => 'カンリシャテスト', 'phone_number' => '000-0000-0001',
                'email' => 'test03@maruchan.dev', 'password' => Hash::make('megurume-admin-!'),
                'role' => 'admin', 'failed_login_attempts' => 0,
                'is_initial_setup_completed' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }
}
