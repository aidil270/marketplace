<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_all_key_pages_render_without_errors(): void
    {
        // 1. Homepage
        $this->get('/')->assertStatus(200);

        // 2. Halaman Produk
        $this->get('/produk')->assertStatus(200);

        // 3. Login
        $this->get('/login')->assertStatus(200);

        // 4. Register
        $this->get('/register')->assertStatus(200);

        // 5. Dashboard Pembeli (dengan user login)
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get('/dashboard')->assertStatus(200);

        // 6. Dashboard Penjual (dengan seller + toko)
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $seller = User::factory()->create(['role_id' => $sellerRole->id]);
        Store::factory()->create(['user_id' => $seller->id]);
        $this->actingAs($seller)->get('/penjual')->assertStatus(200);
    }
}
