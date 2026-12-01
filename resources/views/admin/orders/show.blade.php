<x-admin-layout title="Detail Pesanan">
    <x-slot name="header">
        Detail Pesanan: {{ $order->invoice_number }}
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs text-slate-400 font-mono">Invoice Pesanan</span>
                <h2 class="text-xl font-black text-slate-900 font-mono">{{ $order->invoice_number }}</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Dibuat: {{ $order->created_at->translatedFormat('d F Y, H:i') }}
                </p>
            </div>
            <div class="text-left sm:text-right">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                    {{ $order->status_label }}
                </span>
                <p class="text-[11px] text-slate-400 mt-1">
                    Pembayaran: <strong class="uppercase">{{ $order->payment->status ?? 'pending' }}</strong>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2 text-xs">
                <h3 class="font-bold text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Informasi Pengiriman</h3>
                <div class="flex justify-between">
                    <span class="text-slate-500">Metode Pengiriman:</span>
                    <span class="font-bold text-slate-900">
                        {{ $order->isSellerDelivery() ? 'Diantar Langsung oleh Penjual' : ($order->shipment->courier_name ?? 'Kurir Reguler') }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Biaya Pengantaran:</span>
                    <span class="font-bold text-slate-900 tabular-price">Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Status Pengantaran:</span>
                    <span class="font-semibold text-slate-800">{{ $order->status_label }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Mulai Pengantaran:</span>
                    <span class="font-medium text-slate-800">{{ $order->delivery_started_at ? $order->delivery_started_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Ditandai Sudah Diantar:</span>
                    <span class="font-medium text-slate-800">{{ $order->seller_delivered_at ? $order->seller_delivered_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Selesai Diterima:</span>
                    <span class="font-medium text-slate-800">{{ $order->completed_at ? $order->completed_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2 text-xs">
                <h3 class="font-bold text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Pembeli, Toko & Komisi</h3>
                <div class="flex justify-between">
                    <span class="text-slate-500">Pembeli:</span>
                    <span class="font-bold text-slate-900">{{ $order->user->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Toko:</span>
                    <span class="font-bold text-slate-900">{{ $order->store->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal Produk:</span>
                    <span class="font-semibold text-slate-800 tabular-price">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Komisi Platform ({{ number_format($order->commission_percent, 1) }}%):</span>
                    <span class="font-semibold text-emerald-700 tabular-price">Rp{{ number_format($order->commission_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Pembayaran:</span>
                    <span class="font-black text-primary tabular-price">Rp{{ number_format($order->final_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="flex justify-start">
            <a href="{{ route('admin.commissions.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition">
                &larr; Kembali ke Laporan Komisi
            </a>
        </div>
    </div>
</x-admin-layout>
