<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformReview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPlatformReviewController extends Controller
{
    /**
     * Display marketplace experience reviews summary and list (read-only).
     */
    public function index(Request $request): View
    {
        $totalReviews = PlatformReview::count();
        $averageRating = $totalReviews > 0 ? round((float) PlatformReview::avg('rating'), 1) : 0.0;

        $groupedCounts = PlatformReview::query()
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating');

        $ratingCounts = [];
        for ($star = 5; $star >= 1; $star--) {
            $ratingCounts[$star] = (int) ($groupedCounts[$star] ?? 0);
        }

        $satisfiedCount = $ratingCounts[5] + $ratingCounts[4];
        $satisfiedPercentage = $totalReviews > 0
            ? round(($satisfiedCount / $totalReviews) * 100, 1)
            : 0.0;

        $query = PlatformReview::with(['user', 'order'])->latest();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('invoice_number', 'like', "%{$search}%"));
            });
        }

        if ($ratingFilter = $request->query('rating')) {
            if (in_array((int) $ratingFilter, [1, 2, 3, 4, 5], true)) {
                $query->where('rating', (int) $ratingFilter);
            }
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $reviews = $query->paginate(15)->withQueryString();

        return view('admin.platform-reviews.index', compact(
            'reviews',
            'totalReviews',
            'averageRating',
            'ratingCounts',
            'satisfiedCount',
            'satisfiedPercentage'
        ));
    }

    /**
     * Display a single marketplace experience review (read-only).
     */
    public function show(PlatformReview $platformReview): View
    {
        $platformReview->load(['user', 'order.store']);

        return view('admin.platform-reviews.show', compact('platformReview'));
    }
}
