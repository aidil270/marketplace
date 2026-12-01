<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\PublicMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerProductController extends Controller
{
    /**
     * Tampilkan daftar produk milik toko penjual dengan pencarian & filter.
     */
    public function index(Request $request): View
    {
        $store = auth()->user()->store;

        $categories = Category::orderBy('name')->get();

        $query = $store->products()
            ->with(['primaryImage', 'category'])
            ->withCount('orderItems');

        // Filter nama produk
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->q.'%');
        }

        // Filter kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter jenis penawaran (Produk Fisik / Jasa)
        if ($request->filled('listing_type') && in_array($request->listing_type, [Product::LISTING_PHYSICAL, Product::LISTING_SERVICE], true)) {
            if ($request->listing_type === Product::LISTING_SERVICE) {
                $query->service();
            } else {
                $query->physical();
            }
        }

        // Filter status aktif/nonaktif
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        return view('seller.products.index', compact('products', 'categories'));
    }

    /**
     * Tampilkan form penambahan produk atau jasa baru.
     */
    public function create(): View
    {
        $physicalCategories = Category::where('is_active', true)->physical()->orderBy('name')->get();
        $serviceCategories = Category::where('is_active', true)->service()->orderBy('name')->get();

        return view('seller.products.create', compact('physicalCategories', 'serviceCategories'));
    }

    /**
     * Simpan produk fisik atau jasa baru beserta foto.
     */
    public function store(Request $request): RedirectResponse
    {
        $store = auth()->user()->store;
        $listingType = $request->input('listing_type', Product::LISTING_PHYSICAL);
        if (! in_array($listingType, [Product::LISTING_PHYSICAL, Product::LISTING_SERVICE], true)) {
            $listingType = Product::LISTING_PHYSICAL;
        }

        $validated = $this->validateListing($request, $listingType, false);

        DB::transaction(function () use ($store, $validated, $request, $listingType) {
            // Generate unique slug
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug ?: 'penawaran';
            $counter = 1;
            while (Product::withTrashed()->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $payload = $this->buildListingPayload($validated, $request, $listingType);
            $payload['slug'] = $slug;
            $payload['is_featured'] = false;

            $product = $store->products()->create($payload);

            // Simpan foto-foto produk / portofolio (maksimal 8)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $imageFile) {
                    $path = PublicMediaService::storePublicImage($imageFile, 'products');
                    $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => ($index === 0),
                        'sort_order' => $index,
                    ]);
                }
            }

            // Simpan variasi hanya untuk produk fisik
            if ($listingType === Product::LISTING_PHYSICAL && ! empty($validated['variants'])) {
                foreach ($validated['variants'] as $v) {
                    if (! empty($v['name']) && ! empty($v['value'])) {
                        $product->variants()->create([
                            'name' => trim($v['name']),
                            'value' => trim($v['value']),
                            'additional_price' => ! empty($v['additional_price']) ? $v['additional_price'] : 0,
                            'stock' => ! empty($v['stock']) ? $v['stock'] : $product->stock,
                        ]);
                    }
                }
            }
        });

        $label = $listingType === Product::LISTING_SERVICE ? 'Jasa baru berhasil ditambahkan!' : 'Produk baru berhasil ditambahkan!';

        return redirect()->route('seller.products.index')
            ->with('success', $label);
    }

    /**
     * Tampilkan form edit produk atau jasa.
     */
    public function edit(Product $product): View
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id) {
            abort(403, 'Anda tidak memiliki hak untuk mengedit produk toko lain.');
        }

        $product->load(['images', 'variants', 'category']);
        $physicalCategories = Category::where('is_active', true)->physical()->orderBy('name')->get();
        $serviceCategories = Category::where('is_active', true)->service()->orderBy('name')->get();
        $hasOrderHistory = $product->orderItems()->exists();

        return view('seller.products.edit', compact('product', 'physicalCategories', 'serviceCategories', 'hasOrderHistory'));
    }

    /**
     * Perbarui data produk fisik atau jasa, foto baru, dan variasi.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah produk toko lain.');
        }

        $requestedType = $request->input('listing_type', $product->listing_type ?: Product::LISTING_PHYSICAL);
        if (! in_array($requestedType, [Product::LISTING_PHYSICAL, Product::LISTING_SERVICE], true)) {
            $requestedType = $product->listing_type ?: Product::LISTING_PHYSICAL;
        }

        if ($requestedType !== $product->listing_type && $product->orderItems()->exists()) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['listing_type' => 'Jenis penawaran tidak dapat diubah karena sudah memiliki riwayat transaksi.']);
        }

        $validated = $this->validateListing($request, $requestedType, true);

        DB::transaction(function () use ($product, $validated, $request, $requestedType) {
            $payload = $this->buildListingPayload($validated, $request, $requestedType);
            $product->update($payload);

            // Jika diubah menjadi jasa (tanpa riwayat transaksi), bersihkan variasi fisik
            if ($requestedType === Product::LISTING_SERVICE) {
                $product->variants()->each(function ($variant) {
                    if (! $variant->orderItems()->exists()) {
                        $variant->delete();
                    }
                });
            }

            // Tambah foto baru jika ada
            if ($request->hasFile('new_images')) {
                $currentCount = $product->images()->count();
                $hasPrimary = $product->images()->where('is_primary', true)->exists();

                foreach ($request->file('new_images') as $i => $img) {
                    if ($currentCount >= 8) {
                        break;
                    }
                    $path = PublicMediaService::storePublicImage($img, 'products');
                    $isPrimary = (! $hasPrimary && $i === 0);
                    $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => $isPrimary,
                        'sort_order' => $currentCount + $i,
                    ]);
                    $currentCount++;
                }
            }

            // Sinkronisasi variasi hanya untuk produk fisik
            if ($requestedType === Product::LISTING_PHYSICAL) {
                $submittedVariantIds = [];
                if (! empty($validated['variants'])) {
                    foreach ($validated['variants'] as $v) {
                        if (empty($v['name']) || empty($v['value'])) {
                            continue;
                        }

                        $variantData = [
                            'name' => trim($v['name']),
                            'value' => trim($v['value']),
                            'additional_price' => ! empty($v['additional_price']) ? $v['additional_price'] : 0,
                            'stock' => ! empty($v['stock']) ? $v['stock'] : $product->stock,
                        ];

                        if (! empty($v['id'])) {
                            $existingVariant = ProductVariant::where('product_id', $product->id)
                                ->where('id', $v['id'])
                                ->first();

                            if ($existingVariant) {
                                $existingVariant->update($variantData);
                                $submittedVariantIds[] = $existingVariant->id;
                                continue;
                            }
                        }

                        $newVariant = $product->variants()->create($variantData);
                        $submittedVariantIds[] = $newVariant->id;
                    }
                }

                // Hapus variasi lama yang tidak ada lagi di submit jika belum pernah dipesan
                $product->variants()
                    ->whereNotIn('id', $submittedVariantIds)
                    ->each(function ($variant) {
                        if (! $variant->orderItems()->exists()) {
                            $variant->delete();
                        }
                    });
            }
        });

        $label = $requestedType === Product::LISTING_SERVICE ? 'Jasa berhasil diperbarui!' : 'Produk berhasil diperbarui!';

        return redirect()->route('seller.products.edit', $product->id)
            ->with('success', $label);
    }

    private function validateListing(Request $request, string $listingType, bool $isUpdate): array
    {
        $imageField = $isUpdate ? 'new_images' : 'images';

        $rules = [
            'listing_type' => ['nullable', Rule::in([Product::LISTING_PHYSICAL, Product::LISTING_SERVICE])],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($q) => $q->where('listing_type', $listingType)->where('is_active', true)),
            ],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            $imageField => ['nullable', 'array', 'max:8'],
            "{$imageField}.*" => ['image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];

        if ($listingType === Product::LISTING_SERVICE) {
            $rules = array_merge($rules, [
                'pricing_unit' => ['required', Rule::in(array_keys(Product::PRICING_UNITS))],
                'service_mode' => ['required', Rule::in(array_keys(Product::SERVICE_MODES))],
                'service_duration_min' => ['required', 'integer', 'min:1', 'max:365'],
                'service_duration_max' => ['required', 'integer', 'gte:service_duration_min', 'max:365'],
                'service_duration_unit' => ['required', Rule::in(['jam', 'hari', 'minggu'])],
                'service_scope' => ['nullable', 'string', 'max:2000'],
                'service_area' => [
                    Rule::requiredIf(fn () => in_array($request->input('service_mode'), ['onsite_customer', 'at_provider'], true)),
                    'nullable',
                    'string',
                    'max:255',
                ],
                'service_terms' => ['nullable', 'string', 'max:2000'],
                'service_availability' => ['required', Rule::in(array_keys(Product::SERVICE_AVAILABILITIES))],
            ]);
        } else {
            $rules = array_merge($rules, [
                'stock' => ['required', 'integer', 'min:0'],
                'weight' => ['nullable', 'integer', 'min:1'],
                'variants' => ['nullable', 'array'],
                'variants.*.name' => ['required_with:variants', 'string', 'max:100'],
                'variants.*.value' => ['required_with:variants', 'string', 'max:100'],
                'variants.*.additional_price' => ['nullable', 'numeric', 'min:0'],
                'variants.*.stock' => ['nullable', 'integer', 'min:0'],
            ]);

            if ($isUpdate) {
                $rules['variants.*.id'] = ['nullable', 'integer'];
            }
        }

        return $request->validate($rules, [
            'category_id.exists' => $listingType === Product::LISTING_SERVICE
                ? 'Kategori jasa yang dipilih tidak valid.'
                : 'Kategori produk fisik yang dipilih tidak valid.',
            "{$imageField}.max" => 'Maksimal upload 8 foto.',
            "{$imageField}.*.max" => 'Ukuran setiap foto maksimal 2MB.',
            'service_duration_max.gte' => 'Estimasi maksimum pengerjaan harus lebih besar atau sama dengan minimum.',
            'service_area.required' => 'Wilayah pelayanan wajib diisi untuk jenis pelayanan di lokasi.',
        ]);
    }

    private function buildListingPayload(array $validated, Request $request, string $listingType): array
    {
        $base = [
            'category_id' => $validated['category_id'],
            'listing_type' => $listingType,
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($listingType === Product::LISTING_SERVICE) {
            return array_merge($base, [
                'stock' => 0,
                'weight' => null,
                'service_mode' => $validated['service_mode'],
                'pricing_unit' => $validated['pricing_unit'],
                'service_duration_min' => (int) $validated['service_duration_min'],
                'service_duration_max' => (int) $validated['service_duration_max'],
                'service_duration_unit' => $validated['service_duration_unit'],
                'service_scope' => $validated['service_scope'] ?? null,
                'service_area' => $validated['service_mode'] === 'online' ? null : ($validated['service_area'] ?? null),
                'service_terms' => $validated['service_terms'] ?? null,
                'service_availability' => $validated['service_availability'],
            ]);
        }

        return array_merge($base, [
            'stock' => (int) $validated['stock'],
            'weight' => $validated['weight'] ?? 1000,
            'service_mode' => null,
            'pricing_unit' => null,
            'service_duration_min' => null,
            'service_duration_max' => null,
            'service_duration_unit' => null,
            'service_scope' => null,
            'service_area' => null,
            'service_terms' => null,
            'service_availability' => null,
        ]);
    }

    /**
     * Ubah status aktif/nonaktif produk secara cepat.
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id) {
            abort(403);
        }

        $newStatus = ! $product->is_active;
        $product->update(['is_active' => $newStatus]);

        $message = $newStatus ? 'Produk berhasil diaktifkan kembali.' : 'Produk berhasil dinonaktifkan dari katalog.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Hapus satu foto dari produk.
     */
    public function deleteImage(Product $product, ProductImage $image): RedirectResponse
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id || $image->product_id !== $product->id) {
            abort(403);
        }

        $wasPrimary = $image->is_primary;

        // Hapus file fisik dari storage jika ada
        PublicMediaService::deletePublicFile($image->image_path);

        $image->delete();

        // Jika foto yang dihapus adalah foto utama, jadikan foto pertama yang tersisa sebagai utama
        if ($wasPrimary) {
            $nextImage = $product->images()->first();
            if ($nextImage) {
                $nextImage->update(['is_primary' => true]);
            }
        }

        return redirect()->back()->with('success', 'Foto produk berhasil dihapus.');
    }

    /**
     * Jadikan foto terpilih sebagai foto utama produk.
     */
    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id || $image->product_id !== $product->id) {
            abort(403);
        }

        $product->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return redirect()->back()->with('success', 'Foto utama produk berhasil diubah.');
    }

    /**
     * Hapus produk (Soft Delete jika sudah ada order, Hard Delete jika belum ada order).
     */
    public function destroy(Product $product): RedirectResponse
    {
        $store = auth()->user()->store;
        if ($product->store_id !== $store->id) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus produk ini.');
        }

        // Cek apakah produk sudah pernah dipesan
        $hasOrders = $product->orderItems()->exists();

        if ($hasOrders) {
            // Jangan hapus permanen: nonaktifkan dan soft delete
            $product->update(['is_active' => false]);
            $product->delete();

            return redirect()->route('seller.products.index')
                ->with('info', 'Produk ini sudah memiliki riwayat transaksi, sehingga diarsipkan (soft delete) dan dinonaktifkan demi menjaga integritas data pesanan.');
        }

        // Belum pernah dipesan: hapus permanen beserta fotonya
        foreach ($product->images as $img) {
            PublicMediaService::deletePublicFile($img->image_path);
            $img->delete();
        }

        $product->variants()->delete();
        $product->forceDelete();

        return redirect()->route('seller.products.index')
            ->with('success', 'Produk berhasil dihapus secara permanen.');
    }
}
