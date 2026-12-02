<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $name, array $overrides = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
            'is_active' => true,
            'password' => Hash::make('OldPass123!'),
        ], $overrides));
    }

    public function test_buyer_can_update_password_and_other_device_sessions_and_reset_tokens_are_revoked(): void
    {
        $buyer = $this->createUserWithRole('buyer', 'Pembeli', ['remember_token' => 'old-remember-token']);
        $otherUser = $this->createUserWithRole('buyer', 'Pembeli Lain');

        DB::table('password_reset_tokens')->insert([
            'email' => $buyer->email,
            'token' => Hash::make('reset-token'),
            'created_at' => now(),
        ]);

        DB::table('sessions')->insert([
            [
                'id' => 'other-device-session',
                'user_id' => $buyer->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'OtherDevice',
                'payload' => base64_encode('data'),
                'last_activity' => time(),
            ],
            [
                'id' => 'another-user-session',
                'user_id' => $otherUser->id,
                'ip_address' => '127.0.0.2',
                'user_agent' => 'OtherUser',
                'payload' => base64_encode('data'),
                'last_activity' => time(),
            ],
        ]);

        $response = $this->actingAs($buyer)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'OldPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'password-updated');

        $buyer->refresh();
        $this->assertTrue(Hash::check('NewPass123!', $buyer->password));
        $this->assertFalse(Hash::check('OldPass123!', $buyer->password));
        $this->assertNotSame('NewPass123!', $buyer->password);
        $this->assertNotSame('old-remember-token', $buyer->remember_token);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $buyer->email]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'another-user-session', 'user_id' => $otherUser->id]);

        // Pastikan login dengan password lama gagal dan password baru berhasil
        $this->post('/logout');
        $this->post('/login', ['email' => $buyer->email, 'password' => 'OldPass123!'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $buyer->email, 'password' => 'NewPass123!'])->assertSessionHasNoErrors();
    }

    public function test_seller_can_access_account_password_page_and_update_password(): void
    {
        $seller = $this->createUserWithRole('seller', 'Penjual');
        Store::factory()->create([
            'user_id' => $seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $this->actingAs($seller)->get(route('seller.account.password'))->assertOk()->assertSee('Ganti Password');

        $this->actingAs($seller)
            ->from(route('seller.account.password'))
            ->put(route('password.update'), [
                'current_password' => 'OldPass123!',
                'password' => 'SellerNew99!',
                'password_confirmation' => 'SellerNew99!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('seller.account.password'));

        $this->assertTrue(Hash::check('SellerNew99!', $seller->refresh()->password));
    }

    public function test_admin_can_access_account_password_page_update_password_and_record_audit(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $this->actingAs($admin)->get(route('admin.account.password'))->assertOk()->assertSee('Ganti Password');

        $this->actingAs($admin)
            ->from(route('admin.account.password'))
            ->put(route('password.update'), [
                'current_password' => 'OldPass123!',
                'password' => 'AdminNew99!',
                'password_confirmation' => 'AdminNew99!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.account.password'));

        $this->assertTrue(Hash::check('AdminNew99!', $admin->refresh()->password));
        $this->assertTrue(AdminAuditLog::where('admin_id', $admin->id)->where('action', 'change_own_password')->where('status', 'success')->exists());
    }

    public function test_password_validation_rejects_wrong_current_weak_same_and_mismatched_confirmation(): void
    {
        $user = $this->createUserWithRole('buyer', 'Pembeli');

        // Wrong current password
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'WrongPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        // Same password as current
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'OldPass123!',
            'password_confirmation' => 'OldPass123!',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        // Weak password (no uppercase/number)
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        // Mismatched confirmation
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'Different123!',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(Hash::check('OldPass123!', $user->refresh()->password));
    }

    public function test_guest_inactive_and_deleted_users_cannot_change_password_and_cannot_target_other_user(): void
    {
        // Guest
        $this->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertRedirect('/login');

        // Inactive user
        $inactive = $this->createUserWithRole('buyer', 'Pembeli', ['is_active' => false]);
        $this->actingAs($inactive)->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertRedirect('/login');
        $this->assertTrue(Hash::check('OldPass123!', $inactive->refresh()->password));

        // Soft-deleted user
        $deleted = $this->createUserWithRole('buyer', 'Pembeli');
        $deleted->delete();
        $this->actingAs($deleted)->put('/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertRedirect('/login');
        $this->assertTrue(Hash::check('OldPass123!', User::withTrashed()->find($deleted->id)->password));

        // Cannot change another user's password by passing user_id
        $attacker = $this->createUserWithRole('buyer', 'Pembeli');
        $victim = $this->createUserWithRole('buyer', 'Korban');
        $this->actingAs($attacker)->put('/password', [
            'user_id' => $victim->id,
            'current_password' => 'OldPass123!',
            'password' => 'AttackerNew123!',
            'password_confirmation' => 'AttackerNew123!',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('AttackerNew123!', $attacker->refresh()->password));
        $this->assertTrue(Hash::check('OldPass123!', $victim->refresh()->password));
    }
}
