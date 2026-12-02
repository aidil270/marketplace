<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NavigationAndAuthLinksFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_has_password_change_access_and_can_update_password(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'password' => Hash::make('OldSuperAdmin123!'),
        ]);

        DB::table('sessions')->insert([
            'id' => 'admin-other-device',
            'user_id' => $admin->id,
            'ip_address' => '127.0.0.2',
            'user_agent' => 'OtherAdminDevice',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Dashboard admin menampilkan akses Ganti Password & Pengaturan Akun
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.account.password'))
            ->assertSee('Ganti Password')
            ->assertSee('Pengaturan Akun');

        // Halaman Ganti Password Admin dapat dibuka tanpa 403/404/500
        $this->actingAs($admin)
            ->get(route('admin.account.password'))
            ->assertOk()
            ->assertSee('Ganti Password')
            ->assertSee('Simpan Password');

        // Password saat ini yang salah ditolak
        $this->actingAs($admin)
            ->from(route('admin.account.password'))
            ->put(route('password.update'), [
                'current_password' => 'WrongAdmin123!',
                'password' => 'NewSuperAdmin123!',
                'password_confirmation' => 'NewSuperAdmin123!',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        // Perubahan password berhasil
        $this->actingAs($admin)
            ->from(route('admin.account.password'))
            ->put(route('password.update'), [
                'current_password' => 'OldSuperAdmin123!',
                'password' => 'NewSuperAdmin123!',
                'password_confirmation' => 'NewSuperAdmin123!',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Password berhasil diperbarui.')
            ->assertRedirect(route('admin.account.password'));

        $admin->refresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('NewSuperAdmin123!', $admin->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'admin-other-device']);

        // Password lama ditolak, password baru dapat digunakan untuk login
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'OldSuperAdmin123!'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $admin->email, 'password' => 'NewSuperAdmin123!'])
            ->assertRedirect();
    }

    public function test_login_and_register_pages_display_reciprocal_links(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Belum punya akun?')
            ->assertSee('Daftar sekarang')
            ->assertSee(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Sudah punya akun?')
            ->assertSee('Masuk sekarang')
            ->assertSee(route('login'));
    }

    public function test_seller_sidebar_shows_pengaturan_akun_only_once(): void
    {
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $seller = User::factory()->create(['role_id' => $sellerRole->id]);
        Store::factory()->create([
            'user_id' => $seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $response = $this->actingAs($seller)->get(route('seller.products.index'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '<span>Pengaturan Akun</span>'));
        $this->assertSame(1, substr_count($html, route('seller.account.password')));

        $this->actingAs($seller)
            ->get(route('seller.account.password'))
            ->assertOk()
            ->assertSee('Ganti Password');
    }
}
