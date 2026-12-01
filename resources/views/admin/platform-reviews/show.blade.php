<x-admin-layout title="Detail Ulasan Pengalaman">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 font-heading">Detail Ulasan Pengalaman</h1>
                <p class="text-xs text-slate-500 mt-0.5">Tinjauan feedback pembeli (Read-Only).</p>
            </div>
            <a href="{{ route('admin.platform-reviews.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                &larr; Kembali
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-5 border-b border-slate-100 text-xs">
                <div>
                    <span class="text-slate-400 block">Nama Pembeli</span>
                    <span class="text-sm font-bold text-slate-900 mt-0.5 block">{{ $platformReview->user->name ?? '-' }}</span>
                    <span class="text-slate-500">{{ $platformReview->user->email ?? '' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Nomor Pesanan</span>
                    <span class="text-sm font-bold font-mono text-primary mt-0.5 block">#{{ $platformReview->order->invoice_number ?? '-' }}</span>
                    <span class="text-slate-500">Toko: {{ $platformReview->order->store->name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Tanggal Ulasan</span>
                    <span class="font-semibold text-slate-800 mt-0.5 block">{{ $platformReview->created_at->format('d M Y, H:i') }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Rating Pengalaman</span>
                    <div class="flex items-center gap-1.5 mt-1">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg class="w-5 h-5 {{ $i <= $platformReview->rating ? 'text-amber-400 fill-amber-400' : 'text-slate-200 fill-slate-200' }}" viewBox="0 0 24 24">
                                <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                            </svg>
                        @endfor
                        <span class="ml-1 text-xs font-bold text-amber-700">({{ $platformReview->rating }}/5 &bull; {{ $platformReview->rating_label }})</span>
                    </div>
                </div>
            </div>

            <div>
                <span class="text-xs font-bold text-slate-700 block mb-2">Kategori Pengalaman Dipilih</span>
                @if (!empty($platformReview->feedback_tags))
                    <div class="flex flex-wrap gap-2">
                        @foreach ($platformReview->feedback_tags as $tag)
                            <span class="px-3 py-1 rounded-full bg-blue-50 text-primary border border-blue-200 text-xs font-semibold">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Tidak ada kategori pengalaman yang dipilih.</p>
                @endif
            </div>

            <div>
                <span class="text-xs font-bold text-slate-700 block mb-2">Cerita Pengalaman Pembeli</span>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-800 whitespace-pre-wrap break-words">
                    {{ $platformReview->comment ?: 'Pembeli tidak menuliskan komentar tambahan.' }}
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
