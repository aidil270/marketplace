<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        // 1. Banner slider aktif
        $banners = Banner::where('is_active', true)
            ->where('position', 'home_slider')
            ->orderBy('sort_order')
            ->get();

        // 2. Kategori Produk & Kategori Jasa dengan jumlah penawaran tersedia (konsisten dengan katalog)
        $physicalCategories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->physical()
            ->withCount(['products' => fn ($query) => $query->available()->physical()])
            ->orderBy('name')
            ->take(8)
            ->get();

        $serviceCategories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->service()
            ->withCount(['products' => fn ($query) => $query->available()->service()])
            ->orderBy('name')
            ->get();

        $categories = $physicalCategories;

        // Filter penawaran: all | physical | service
        $offerType = $request->input('type', 'all');
        if (! in_array($offerType, ['all', 'physical', 'service'], true)) {
            $offerType = 'all';
        }

        // 3. Produk/penawaran terlaris
        $topProducts = Product::available()
            ->with(['store', 'category', 'primaryImage'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withCount('orderItems')
            ->orderByDesc('order_items_count')
            ->take(6)
            ->get();

        // 4. Rekomendasi penawaran (paginated)
        $recommendedQuery = Product::available()
            ->with(['store', 'category', 'primaryImage'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($offerType === 'physical') {
            $recommendedQuery->physical();
        } elseif ($offerType === 'service') {
            $recommendedQuery->service();
        }

        $recommendedProducts = $recommendedQuery->latest()->paginate(18)->withQueryString();

        // Ambil ID semua produk di wishlist pengguna dalam 1 query untuk menghindari N+1
        $wishlistProductIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
            : [];

        return view('welcome', compact(
            'banners',
            'categories',
            'physicalCategories',
            'serviceCategories',
            'offerType',
            'topProducts',
            'recommendedProducts',
            'wishlistProductIds'
        ));
    }
}
