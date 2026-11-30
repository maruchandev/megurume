<?php

namespace Database\Seeders;

use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class EmployeeSampleSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('サンプル社員はlocal・testing環境でのみ追加できます。');
        }

        DB::transaction(function () {
            $count = DB::table('users')->where('role', 'employee')->whereNull('deleted_at')->count();
            $needed = max(0, 15 - $count);
            if ($needed === 0) {
                return;
            }

            $faker = Factory::create('ja_JP');
            $faker->seed(202615);
            $password = Hash::make('1234');
            $added = 0;

            for ($number = 1; $added < $needed; $number++) {
                $employeeId = sprintf('sample%04d', $number);
                $email = $employeeId.'@example.com';
                // 削除済みも含めて確認し、既存アカウントのIDやメールを再利用しない。
                if (DB::table('users')->where('employee_id', $employeeId)->orWhere('email', $email)->exists()) {
                    continue;
                }

                $completed = $number % 4 !== 0;
                DB::table('users')->insert([
                    'employee_id' => $employeeId,
                    'username' => $completed ? 'サンプル社員'.$number : null,
                    'full_name' => $faker->name(),
                    'full_name_kana' => $completed ? $faker->kanaName() : null,
                    'phone_number' => $completed ? sprintf('090-0000-%04d', $number) : null,
                    'email' => $email,
                    'password' => $password,
                    'role' => 'employee',
                    'failed_login_attempts' => 0,
                    'is_initial_setup_completed' => $completed,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $added++;
            }
        });
    }
}
