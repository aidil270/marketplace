<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    /**
     * Tampilkan detail pesanan untuk pemantauan administrator (read-only).
     */
    public function show(int $order): View
    {
        $orderModel = Order::with([
            'user',
            'store',
            'items.product.primaryImage',
            'items.variant',
            'payment',
            'shipment',
            'voucher',
        ])->findOrFail($order);

        return view('admin.orders.show', ['order' => $orderModel]);
    }
}
