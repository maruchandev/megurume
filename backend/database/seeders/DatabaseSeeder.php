<?php

namespace Database\Seeders;

use App\Models\User;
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
        $attributes = User::factory()->make([
            'employee_id' => 'DEV-0001',
            'full_name' => 'Test User',
            'email' => 'test@example.com',
        ])->getAttributes();

        User::firstOrCreate(['employee_id' => 'DEV-0001'], $attributes);
    }
}
