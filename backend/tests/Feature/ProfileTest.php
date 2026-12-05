<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_and_update_only_their_own_profile(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true, 'full_name' => '更新前の氏名']);
        $other = User::factory()->create(['full_name' => '別の社員の氏名']);
        $oldHash = $employee->password;
        Password::broker()->createToken($employee);

        $this->actingAs($employee)->get(route('home'))
            ->assertSee('href="'.route('profile.show').'"', false);
        $this->get(route('profile.show'))->assertOk()
            ->assertSee('更新前の氏名')
            ->assertDontSee('別の社員の氏名')
            ->assertDontSee($oldHash);

        $this->patch(route('profile.update'), [
            'full_name' => '更新後の氏名',
            'full_name_kana' => 'コウシンゴ',
            'username' => 'profile-name',
            'phone_number' => '999-999-9999',
            'email' => 'updated@example.com',
            'id' => $other->id,
            'employee_id' => $other->employee_id,
            'role' => 'admin',
        ])->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();

        $updated = $employee->fresh();
        $this->actingAs($updated)->get(route('profile.show'))
            ->assertSee('プロフィールを更新しました。')->assertSee('999-999-9999');
        $this->assertSame('更新後の氏名', $updated->full_name);
        $this->assertSame('updated@example.com', $updated->email);
        $this->assertSame('999-999-9999', $updated->phone_number);
        $this->assertSame($employee->employee_id, $updated->employee_id);
        $this->assertSame('employee', $updated->role);
        $this->assertSame($oldHash, $updated->password);
        $this->assertSame('別の社員の氏名', $other->fresh()->full_name);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
    }

    public function test_password_change_checks_current_password_and_saves_the_form_atomically(): void
    {
        $employee = User::factory()->create([
            'password' => 'old-password',
            'is_initial_setup_completed' => true,
            'full_name' => '更新前の氏名',
        ]);
        $data = [
            'full_name' => '更新後の氏名',
            'email' => $employee->email,
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
        $token = Password::broker()->createToken($employee);

        $this->actingAs($employee)->patch(route('profile.update'), $data)
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrors('current_password', null, 'profile')
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password');
        $this->get(route('profile.show'))->assertSee('data-reopen', false)->assertDontSee('wrong-password');
        $this->assertSame('更新前の氏名', $employee->fresh()->full_name);
        $this->assertTrue(Password::broker()->tokenExists($employee, $token));

        $data['current_password'] = 'old-password';
        $this->patch(route('profile.update'), array_replace($data, ['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password', null, 'profile');
        $this->patch(route('profile.update'), $data)->assertRedirect(route('profile.show'));
        $this->assertTrue(Hash::check('new-password', $employee->fresh()->password));
        $this->assertSame('更新後の氏名', $employee->fresh()->full_name);
        $this->assertFalse(Password::broker()->tokenExists($employee, $token));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['employee_id' => $employee->employee_id, 'password' => 'new-password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_email_cannot_be_changed_to_another_employees_address(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $other = User::factory()->create();
        $other->delete();

        $this->actingAs($employee)->patch(route('profile.update'), [
            'full_name' => $employee->full_name,
            'email' => $other->email,
        ])->assertRedirect(route('profile.show'))->assertSessionHasErrors('email', null, 'profile');

        $this->assertSame($employee->email, $employee->fresh()->email);
    }

    public function test_only_employees_who_completed_setup_can_access_the_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'))->assertRedirect(route('login'));

        $employee = User::factory()->create(['is_initial_setup_completed' => false]);
        $this->actingAs($employee)->get(route('profile.show'))->assertRedirect(route('initial-setup'));
        $this->patch(route('profile.update'))->assertRedirect(route('initial-setup'));

        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);
        $this->actingAs($admin)->get(route('profile.show'))->assertRedirect(route('home'));
        $this->patch(route('profile.update'))->assertRedirect(route('home'));
    }
}
