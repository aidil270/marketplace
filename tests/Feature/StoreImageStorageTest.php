<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\PublicMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreImageStorageTest extends TestCase
{
    use RefreshDatabase;

    private function createSellerWithStore(string $email = 'seller-img@example.com'): array
    {
        $role = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => $email,
            'is_active' => true,
        ]);

        $store = Store::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'verification_status' => 'approved',
            'city' => 'Jakarta',
            'phone' => '081234567890',
        ]);

        return [$user, $store];
    }

    public function test_seller_can_upload_store_logo_and_banner_and_serve_via_storage_route(): void
    {
        Storage::fake('public');
        [$seller, $store] = $this->createSellerWithStore();

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);
        $banner = UploadedFile::fake()->image('banner.jpg', 1200, 400);

        $response = $this->actingAs($seller)->put(route('seller.store.update'), [
            'name' => $store->name,
            'city' => $store->city,
            'phone' => $store->phone,
            'logo' => $logo,
            'banner' => $banner,
        ]);

        $response->assertRedirect(route('seller.store.edit'));
        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertNotNull($store->logo);
        $this->assertNotNull($store->banner);
        $this->assertStringStartsWith('/media/stores/logos/', $store->logo);
        $this->assertStringStartsWith('/media/stores/banners/', $store->banner);

        $logoRel = PublicMediaService::extractRelativePath($store->logo);
        $bannerRel = PublicMediaService::extractRelativePath($store->banner);

        Storage::disk('public')->assertExists($logoRel);
        Storage::disk('public')->assertExists($bannerRel);

        // Pastikan gambar dapat diakses melalui HTTP GET /storage/{path}
        $logoRes = $this->get($store->logo_url);
        $logoRes->assertOk();
        $this->assertStringContainsString('image/', (string) $logoRes->headers->get('Content-Type'));

        $bannerRes = $this->get($store->banner_url);
        $bannerRes->assertOk();
        $this->assertStringContainsString('image/', (string) $bannerRes->headers->get('Content-Type'));

        // Pastikan sidebar, profil toko, dan halaman toko publik merender URL logo
        $this->actingAs($seller)->get(route('seller.store.edit'))
            ->assertOk()
            ->assertSee($store->logo_url, false)
            ->assertSee($store->banner_url, false);

        $this->get(route('stores.show', $store->slug))
            ->assertOk()
            ->assertSee($store->logo_url, false)
            ->assertSee($store->banner_url, false);
    }

    public function test_replacing_store_logo_deletes_old_file_and_shows_new_logo(): void
    {
        Storage::fake('public');
        [$seller, $store] = $this->createSellerWithStore();

        $oldFile = UploadedFile::fake()->image('old-logo.png', 150, 150);
        $this->actingAs($seller)->put(route('seller.store.update'), [
            'name' => $store->name,
            'city' => $store->city,
            'phone' => $store->phone,
            'logo' => $oldFile,
        ])->assertRedirect();

        $store->refresh();
        $oldRel = PublicMediaService::extractRelativePath($store->logo);
        Storage::disk('public')->assertExists($oldRel);

        $newFile = UploadedFile::fake()->image('new-logo.webp', 150, 150);
        $this->actingAs($seller)->put(route('seller.store.update'), [
            'name' => $store->name,
            'city' => $store->city,
            'phone' => $store->phone,
            'logo' => $newFile,
        ])->assertRedirect();

        $store->refresh();
        $newRel = PublicMediaService::extractRelativePath($store->logo);

        $this->assertNotSame($oldRel, $newRel);
        Storage::disk('public')->assertMissing($oldRel);
        Storage::disk('public')->assertExists($newRel);

        $this->get($store->logo_url)->assertOk();
    }

    public function test_invalid_file_is_rejected_and_existing_logo_is_preserved(): void
    {
        Storage::fake('public');
        [$seller, $store] = $this->createSellerWithStore();

        $validLogo = UploadedFile::fake()->image('valid.png', 120, 120);
        $this->actingAs($seller)->put(route('seller.store.update'), [
            'name' => $store->name,
            'city' => $store->city,
            'phone' => $store->phone,
            'logo' => $validLogo,
        ])->assertRedirect();

        $store->refresh();
        $originalLogo = $store->logo;
        $originalRel = PublicMediaService::extractRelativePath($originalLogo);

        $invalidFile = UploadedFile::fake()->create('malicious.php', 10, 'application/x-php');
        $res = $this->actingAs($seller)->put(route('seller.store.update'), [
            'name' => $store->name,
            'city' => $store->city,
            'phone' => $store->phone,
            'logo' => $invalidFile,
        ]);

        $res->assertSessionHasErrors('logo');
        $store->refresh();
        $this->assertSame($originalLogo, $store->logo);
        Storage::disk('public')->assertExists($originalRel);
    }

    public function test_seller_cannot_modify_another_sellers_store_images(): void
    {
        Storage::fake('public');
        [$sellerA, $storeA] = $this->createSellerWithStore('sellera@example.com');
        [$sellerB, $storeB] = $this->createSellerWithStore('sellerb@example.com');

        $logoA = UploadedFile::fake()->image('logo-a.png', 100, 100);
        $this->actingAs($sellerA)->put(route('seller.store.update'), [
            'name' => $storeA->name,
            'city' => $storeA->city,
            'phone' => $storeA->phone,
            'logo' => $logoA,
        ])->assertRedirect();

        $storeA->refresh();
        $originalLogoA = $storeA->logo;

        // Seller B update hanya boleh mengubah storeB, tidak pernah storeA
        $logoB = UploadedFile::fake()->image('logo-b.png', 100, 100);
        $this->actingAs($sellerB)->put(route('seller.store.update'), [
            'name' => $storeB->name,
            'city' => $storeB->city,
            'phone' => $storeB->phone,
            'logo' => $logoB,
        ])->assertRedirect();

        $storeA->refresh();
        $storeB->refresh();
        $this->assertSame($originalLogoA, $storeA->logo);
        $this->assertNotSame($originalLogoA, $storeB->logo);
    }

    public function test_private_files_and_path_traversal_cannot_be_accessed_via_public_storage_route(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        Storage::disk('public')->put('chat-attachments/1/secret.png', 'fake');
        Storage::disk('public')->put('complaints/1/evidence.png', 'fake');
        Storage::disk('private')->put('chat-attachments/1/secret.png', 'secret-bytes');

        $this->get('/media/chat-attachments/1/secret.png')->assertNotFound();
        $this->get('/media/complaints/1/evidence.png')->assertNotFound();
        $this->get('/media/../.env')->assertNotFound();

        // Pengguna tidak berhak tetap diblokir pada route chat attachment privat
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $buyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $outsider = User::factory()->create(['role_id' => $buyerRole->id]);
        [, $store] = $this->createSellerWithStore('seller-chat@example.com');

        $conv = Conversation::create([
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
        ]);

        $msg = Message::create([
            'conversation_id' => $conv->id,
            'sender_id' => $buyer->id,
            'body' => 'Bukti',
            'attachment_path' => 'chat-attachments/1/secret.png',
            'attachment_mime_type' => 'image/png',
        ]);

        $this->actingAs($outsider)
            ->get(route('chat.attachment', $msg))
            ->assertForbidden();
    }

    public function test_product_images_and_localhost_url_normalization_work(): void
    {
        Storage::fake('public');
        [$seller, $store] = $this->createSellerWithStore('seller-prod@example.com');
        $category = Category::factory()->create(['is_active' => true]);

        $productImage = UploadedFile::fake()->image('produk.jpg', 400, 400);

        $this->actingAs($seller)->post(route('seller.products.store'), [
            'category_id' => $category->id,
            'name' => 'Produk Uji Storage',
            'description' => 'Deskripsi produk uji storage yang cukup panjang.',
            'price' => 50000,
            'stock' => 10,
            'weight' => 500,
            'is_active' => 1,
            'images' => [$productImage],
        ])->assertRedirect(route('seller.products.index'));

        $product = Product::where('store_id', $store->id)->firstOrFail();
        $img = $product->images()->firstOrFail();

        $this->assertStringStartsWith('/media/products/', $img->image_path);
        $this->get($img->image_path)->assertOk();

        // Normalisasi URL localhost lama menjadi relative /media/...
        $this->assertSame(
            '/media/stores/logos/sample.png',
            PublicMediaService::url('http://localhost/storage/stores/logos/sample.png')
        );
        $this->assertSame(
            '/media/stores/logos/sample.png',
            PublicMediaService::url('http://127.0.0.1:8000/storage/stores/logos/sample.png')
        );
        $this->assertNull(PublicMediaService::url('/storage/'));
    }
}
