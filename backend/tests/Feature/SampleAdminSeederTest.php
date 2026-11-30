<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SampleAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_default_seeding_creates_only_one_admin_and_no_samples(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('restaurants', 0);
        $this->assertDatabaseCount('genres', 0);
    }

    public function test_reset_and_rebuild_keep_admin_id_password_and_profile(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'basic'])->assertSuccessful();
        $admin = User::where('employee_id', 'admin')->firstOrFail();
        $admin->update(['password' => 'changed-app-password', 'full_name' => '管理者の変更済み氏名']);
        $original = DB::table('users')->find($admin->id);

        $this->artisan('sample:reset', ['--yes' => true])->assertSuccessful();
        $this->artisan('sample:reset', ['--yes' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertEquals($original, DB::table('users')->find($admin->id));
        $this->artisan('sample:setup', ['--pattern' => 'basic'])->assertSuccessful();
        $this->artisan('sample:setup', ['--pattern' => 'basic', '--reset' => true, '--yes' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 3);
        $this->assertEquals($original, DB::table('users')->find($admin->id));
        $this->assertTrue(Hash::check('changed-app-password', User::findOrFail($admin->id)->password));
    }

    public function test_reset_on_an_empty_database_prepares_only_the_admin(): void
    {
        $this->artisan('sample:reset', ['--yes' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['employee_id' => 'admin', 'role' => 'admin']);
        $this->assertDatabaseCount('restaurants', 0);
    }
}
