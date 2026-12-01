<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PlatformReview;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PlatformReviewController extends Controller
{
    /**
     * Store a marketplace experience review for a completed order.
     */
    public function store(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($order->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        if ($order->status !== 'completed') {
            return $this->errorResponse($request, 'Ulasan pengalaman hanya dapat diberikan untuk pesanan yang sudah selesai.', 422);
        }

        if ($order->items()->whereDoesntHave('review')->exists()) {
            return $this->errorResponse($request, 'Silakan lengkapi ulasan produk pada pesanan ini terlebih dahulu.', 422);
        }

        if (PlatformReview::where('order_id', $order->id)->exists()) {
            return $this->errorResponse($request, 'Ulasan pengalaman untuk pesanan ini sudah pernah dikirim.', 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback_tags' => ['nullable', 'array'],
            'feedback_tags.*' => ['string', Rule::in(PlatformReview::ALLOWED_TAGS)],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating pengalaman (1-5 bintang).',
            'rating.integer' => 'Rating pengalaman harus berupa angka bulat.',
            'rating.min' => 'Rating pengalaman minimal 1 bintang.',
            'rating.max' => 'Rating pengalaman maksimal 5 bintang.',
            'feedback_tags.*.in' => 'Kategori pengalaman yang dipilih tidak valid.',
            'comment.max' => 'Cerita pengalaman maksimal 1.000 karakter.',
        ]);

        $tags = isset($validated['feedback_tags'])
            ? array_values(array_unique($validated['feedback_tags']))
            : null;

        $comment = isset($validated['comment']) ? trim($validated['comment']) : null;
        if ($comment === '') {
            $comment = null;
        }

        try {
            $platformReview = PlatformReview::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'rating' => (int) $validated['rating'],
                'feedback_tags' => !empty($tags) ? $tags : null,
                'comment' => $comment,
            ]);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return $this->errorResponse($request, 'Ulasan pengalaman untuk pesanan ini sudah pernah dikirim.', 422);
            }
            throw $e;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Terima kasih atas ulasan Anda!',
                'platform_review_id' => $platformReview->id,
            ]);
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', 'Terima kasih atas ulasan pengalaman Anda!');
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('orders.show', $request->route('order'))
            ->with('error', $message);
    }
}
