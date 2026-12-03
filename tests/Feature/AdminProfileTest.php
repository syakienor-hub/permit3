<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_manager_can_view_profile_page(): void
    {
        foreach (['staff', 'manager'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/admin/profile')
                ->assertOk();
        }
    }

    public function test_other_roles_cannot_access_profile_page(): void
    {
        foreach (['divisi', 'superadmin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/admin/profile')
                ->assertForbidden();
        }
    }

    public function test_username_can_be_updated(): void
    {
        $user = User::factory()->create(['role' => 'staff', 'username' => 'staff_lama']);

        $response = $this->actingAs($user)
            ->patch('/admin/profile', ['username' => 'staff_baru']);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('staff_baru', $user->refresh()->username);
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'sudah_ada']);
        $user = User::factory()->create(['role' => 'manager', 'username' => 'manager_lama']);

        $response = $this->actingAs($user)
            ->patch('/admin/profile', ['username' => 'sudah_ada']);

        $response->assertSessionHasErrors('username');
        $this->assertSame('manager_lama', $user->refresh()->username);
    }

    public function test_password_can_be_updated_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'role' => 'staff',
            'password' => Hash::make('password-lama'),
        ]);

        $response = $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(Hash::check('password-baru', $user->refresh()->password));
    }

    public function test_password_update_requires_correct_current_password(): void
    {
        $user = User::factory()->create([
            'role' => 'manager',
            'password' => Hash::make('password-lama'),
        ]);

        $response = $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password-lama', $user->refresh()->password));
    }
}
