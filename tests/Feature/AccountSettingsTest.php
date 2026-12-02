<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_or_change_account_settings(): void
    {
        $this->get('/account/settings')->assertRedirect('/login');
        $this->put('/account/profile', [])->assertRedirect('/login');
        $this->put('/account/password', [])->assertRedirect('/login');
    }

    public function test_each_role_can_view_and_update_only_its_own_profile_without_changing_its_role(): void
    {
        foreach (['admin', 'operator', 'customer'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $other = User::factory()->create(['role' => 'customer']);

            $this->actingAs($user)->get('/account/settings')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Account/Settings')
                    ->where('profile.email', $user->email)
                    ->where('profile.role', $role));

            $this->put('/account/profile', [
                'name' => 'Nama Baru '.$role,
                'email' => $user->email,
                'phone' => '+62 812 1234',
                'company_name' => 'Delixie',
                'role' => 'admin',
                'password' => 'tampered-password',
            ])->assertRedirect();

            $user->refresh();
            $this->assertSame('Nama Baru '.$role, $user->name);
            $this->assertSame($role, $user->role);
            $this->assertSame('+62 812 1234', $user->phone);
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertSame('customer', $other->fresh()->role);
            $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'account.profile.updated']);
        }
    }

    public function test_profile_rejects_duplicate_email_without_changing_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->put('/account/profile', [
            'name' => 'Changed Name',
            'email' => $other->email,
        ])->assertSessionHasErrors('email');

        $this->assertNotSame('Changed Name', $user->fresh()->name);
    }

    public function test_changing_email_requires_current_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/account/profile', [
            'name' => $user->name,
            'email' => 'new.email@example.com',
        ])->assertSessionHasErrors('current_password');

        $this->put('/account/profile', [
            'name' => $user->name,
            'email' => 'new.email@example.com',
            'current_password' => 'password',
        ])->assertRedirect();

        $this->assertSame('new.email@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_password_change_requires_current_password_and_logs_no_secrets(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $this->actingAs($user);

        $this->put('/account/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->put('/account/password', [
            'current_password' => 'old-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $log = AuditLog::where('action', 'account.password.updated')->firstOrFail();
        $this->assertNull($log->old_values);
        $this->assertNull($log->new_values);
    }
}
