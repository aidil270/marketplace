<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StoreController extends Controller
{
    /**
     * Tampilkan halaman publik profil toko beserta katalog produk, jasa, dan ulasan.
     */
    public function show(Request $request, string $slug): View
    {
        $store = Store::where('slug', $slug)
            ->where('is_active', true)
            ->where('verification_status', 'approved')
            ->whereHas('user', function ($uq) {
                $uq->whereNull('deleted_at')->where('is_active', true);
            })
            ->firstOrFail();

        $isOwner = Auth::check() && Auth::id() === $store->user_id;

        // Statistik aktual toko (terpisah antara produk fisik, jasa, rating toko, dan jumlah ulasan)
        $totalPhysicalCount = $store->products()->available()->physical()->count();
        $totalServicesCount = $store->products()->available()->service()->count();
        $totalAllOfferingsCount = $totalPhysicalCount + $totalServicesCount;
        $totalProductsCount = $totalAllOfferingsCount;

        $storeReviewsBase = Review::whereHas('product', fn ($q) => $q->where('store_id', $store->id));
        $reviewsCount = (clone $storeReviewsBase)->count();
        $averageRating = $reviewsCount > 0
            ? round((float) (clone $storeReviewsBase)->avg('rating'), 1)
            : null;

        $activeTab = $request->query('tab', 'all');
        if (! in_array($activeTab, ['all', 'physical', 'service', 'reviews'], true)) {
            $activeTab = 'all';
        }

        // Kategori yang dimiliki toko ini (mengikuti tab aktif bila product/service)
        $categories = Category::whereHas('products', function ($query) use ($store, $activeTab) {
            $query->where('store_id', $store->id)->available();
            if ($activeTab === 'physical') {
                $query->physical();
            } elseif ($activeTab === 'service') {
                $query->service();
            }
        })->orderBy('name')->get();

        $reviews = null;
        $products = null;

        if ($activeTab === 'reviews') {
            $reviews = (clone $storeReviewsBase)
                ->with(['user', 'product', 'images'])
                ->latest()
                ->paginate(10)
                ->withQueryString();
        } else {
            $productsQuery = $store->products()
                ->available()
                ->with(['store', 'primaryImage', 'category'])
                ->withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->withCompletedSales();

            if ($activeTab === 'physical') {
                $productsQuery->physical();
            } elseif ($activeTab === 'service') {
                $productsQuery->service();
            }

            if ($request->filled('q')) {
                $productsQuery->where('name', 'like', '%'.$request->q.'%');
            }

            if ($request->filled('category')) {
                $productsQuery->whereHas('category', function ($query) use ($request) {
                    $query->where('slug', $request->category);
                });
            }

            match ($request->query('sort', 'newest')) {
                'price_asc' => $productsQuery->orderBy('price', 'asc'),
                'price_desc' => $productsQuery->orderBy('price', 'desc'),
                'popular' => $productsQuery->orderByDesc('completed_sales_count')->orderByDesc('created_at')->orderByDesc('id'),
                default => $productsQuery->orderByDesc('created_at')->orderByDesc('id'),
            };

            $products = $productsQuery->paginate(12)->withQueryString();
        }

        $bestsellerIds = Product::available()
            ->where('store_id', $store->id)
            ->withCompletedSales()
            ->hasCompletedSales()
            ->orderByDesc('completed_sales_count')
            ->orderByDesc('created_at')
            ->take(6)
            ->pluck('id')
            ->all();

        $wishlistProductIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
            : [];

        return view('stores.show', compact(
            'store',
            'isOwner',
            'activeTab',
            'products',
            'reviews',
            'categories',
            'reviewsCount',
            'averageRating',
            'totalProductsCount',
            'totalPhysicalCount',
            'totalServicesCount',
            'totalAllOfferingsCount',
            'bestsellerIds',
            'wishlistProductIds'
        ));
    }
}
