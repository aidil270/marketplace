<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewStorePendingNotification;
use App\Services\PublicMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerStoreController extends Controller
{
    /**
     * Tampilkan halaman formulir edit profil toko penjual.
     */
    public function edit(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $availableAreas = collect(config('shipping.delivery_areas', []))
            ->merge([$store->city])
            ->merge(Address::query()->distinct()->pluck('city'))
            ->merge(Store::query()->distinct()->pluck('city'))
            ->filter(fn ($city) => is_string($city) && trim($city) !== '')
            ->map(fn ($city) => trim($city))
            ->unique(fn ($city) => mb_strtolower($city))
            ->sort()
            ->values()
            ->all();

        return view('seller.store.edit', compact('store', 'availableAreas'));
    }

    /**
     * Perbarui data profil toko penjual.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('stores', 'name')->ignore($store->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ], [
            'name.unique' => 'Nama toko sudah dipakai oleh penjual lain.',
            'logo.max' => 'Ukuran logo toko maksimal 2MB.',
            'banner.max' => 'Ukuran banner toko maksimal 4MB.',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'city' => $validated['city'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
        ];

        $oldLogo = $store->logo;
        $oldBanner = $store->banner;
        $newLogo = null;
        $newBanner = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogo = PublicMediaService::storePublicImage($request->file('logo'), 'stores/logos');
                $updateData['logo'] = $newLogo;
            }

            if ($request->hasFile('banner')) {
                $newBanner = PublicMediaService::storePublicImage($request->file('banner'), 'stores/banners');
                $updateData['banner'] = $newBanner;
            }

            $store->update($updateData);
        } catch (\Throwable $e) {
            if ($newLogo !== null) {
                PublicMediaService::deletePublicFile($newLogo);
            }
            if ($newBanner !== null) {
                PublicMediaService::deletePublicFile($newBanner);
            }

            Log::error('Gagal memperbarui gambar profil toko: ' . $e->getMessage(), [
                'store_id' => $store->id,
                'user_id' => $user->id,
            ]);

            return redirect()->route('seller.store.edit')
                ->withInput()
                ->withErrors(['logo' => 'Gagal menyimpan gambar toko ke penyimpanan. Silakan coba lagi.']);
        }

        if ($newLogo !== null && $oldLogo && $oldLogo !== $newLogo) {
            PublicMediaService::deletePublicFile($oldLogo);
        }

        if ($newBanner !== null && $oldBanner && $oldBanner !== $newBanner) {
            PublicMediaService::deletePublicFile($oldBanner);
        }

        return redirect()->route('seller.store.edit')
            ->with('success', 'Informasi profil toko Anda berhasil diperbarui!');
    }

    /**
     * Perbarui pengaturan pengantaran langsung oleh penjual.
     */
    public function updateDelivery(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $enabled = $request->boolean('seller_delivery_enabled');

        $rules = [
            'seller_delivery_enabled' => ['nullable', 'boolean'],
            'seller_delivery_fee' => [$enabled ? 'required' : 'nullable', 'numeric', 'min:0'],
            'seller_delivery_areas' => [$enabled ? 'required' : 'nullable', 'array', $enabled ? 'min:1' : 'min:0'],
            'seller_delivery_areas.*' => ['string', 'max:100'],
            'seller_delivery_estimate_min' => [$enabled ? 'required' : 'nullable', 'integer', 'min:1', 'max:720'],
            'seller_delivery_estimate_max' => [$enabled ? 'required' : 'nullable', 'integer', 'min:1', 'max:720'],
            'seller_delivery_estimate_unit' => [$enabled ? 'required' : 'nullable', 'in:jam,hari'],
            'seller_delivery_note' => ['nullable', 'string', 'max:500'],
        ];

        if ($enabled && $request->filled('seller_delivery_estimate_min')) {
            $rules['seller_delivery_estimate_max'][] = 'gte:seller_delivery_estimate_min';
        }

        $validated = $request->validate($rules, [
            'seller_delivery_fee.required' => 'Biaya pengantaran wajib diisi (isi 0 untuk gratis).',
            'seller_delivery_fee.min' => 'Biaya pengantaran tidak boleh bernilai negatif.',
            'seller_delivery_areas.required' => 'Pilih minimal satu wilayah kota/kabupaten pengantaran.',
            'seller_delivery_areas.min' => 'Pilih minimal satu wilayah kota/kabupaten pengantaran.',
            'seller_delivery_estimate_min.required' => 'Estimasi minimum pengantaran wajib diisi.',
            'seller_delivery_estimate_min.min' => 'Estimasi minimum pengantaran minimal 1.',
            'seller_delivery_estimate_max.required' => 'Estimasi maksimum pengantaran wajib diisi.',
            'seller_delivery_estimate_max.gte' => 'Estimasi maksimum harus lebih besar atau sama dengan estimasi minimum.',
            'seller_delivery_estimate_unit.in' => 'Satuan estimasi harus jam atau hari.',
        ]);

        $areas = collect($validated['seller_delivery_areas'] ?? [])
            ->map(fn ($area) => trim((string) $area))
            ->filter(fn ($area) => $area !== '')
            ->unique(fn ($area) => mb_strtolower($area))
            ->values()
            ->all();

        $store->update([
            'seller_delivery_enabled' => $enabled,
            'seller_delivery_fee' => $enabled ? round((float) ($validated['seller_delivery_fee'] ?? 0), 2) : ($store->seller_delivery_fee ?? 0),
            'seller_delivery_areas' => $enabled ? $areas : ($store->seller_delivery_areas ?? []),
            'seller_delivery_estimate_min' => $enabled ? (int) $validated['seller_delivery_estimate_min'] : $store->seller_delivery_estimate_min,
            'seller_delivery_estimate_max' => $enabled ? (int) $validated['seller_delivery_estimate_max'] : $store->seller_delivery_estimate_max,
            'seller_delivery_estimate_unit' => $enabled ? ($validated['seller_delivery_estimate_unit'] ?? 'jam') : ($store->seller_delivery_estimate_unit ?? 'jam'),
            'seller_delivery_note' => $validated['seller_delivery_note'] ?? null,
        ]);

        return redirect()->route('seller.store.edit')
            ->with('success', $enabled
                ? 'Pengaturan pengantaran langsung berhasil diaktifkan dan disimpan.'
                : 'Pengantaran langsung dinonaktifkan dan pengaturan berhasil disimpan.');
    }

    /**
     * Mengajukan ulang verifikasi toko setelah ditolak oleh admin.
     */
    public function reapply(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        if (! $store || $store->verification_status !== 'rejected') {
            return redirect()->back()->with('error', 'Toko tidak dalam status ditolak untuk pengajuan ulang verifikasi.');
        }

        $store->update([
            'verification_status' => 'pending',
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        try {
            $activeAdmins = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->where('is_active', true)->get();
            foreach ($activeAdmins as $admin) {
                $admin->notify(new NewStorePendingNotification($store, true));
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi pengajuan ulang toko ke admin: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'Permohonan verifikasi toko Anda telah berhasil diajukan ulang. Mohon tunggu persetujuan administrator.');
    }
}
