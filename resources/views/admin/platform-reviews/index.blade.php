<x-admin-layout title="Ulasan Pengalaman Marketplace">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 font-heading">Ulasan Pengalaman Berbelanja</h1>
                <p class="text-xs text-slate-500 mt-0.5">Evaluasi kepuasan pembeli terhadap pengalaman menggunakan marketplace TokoKu (Read-Only).</p>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Total Ulasan Pengalaman</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($totalReviews) }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Rata-rata Rating</p>
                        <div class="flex items-baseline gap-1.5 mt-1">
                            <p class="text-2xl font-black text-slate-900">{{ number_format($averageRating, 1) }}</p>
                            <span class="text-xs font-semibold text-slate-400">/ 5.0</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 fill-amber-400" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Kepuasan (Rating 4–5 Bintang)</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <p class="text-2xl font-black text-emerald-600">{{ number_format($satisfiedPercentage, 1) }}%</p>
                            <span class="text-xs text-slate-400">({{ $satisfiedCount }} ulasan)</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/></svg>
                    </div>
                </div>
            </div>

            <!-- Horizontal Progress Bar Distribution -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-extrabold text-slate-900 font-heading">Distribusi Rating Pengalaman</h2>
                    <span class="text-xs text-slate-400">1 - 5 Bintang</span>
                </div>
                <div class="space-y-3">
                    @for ($star = 5; $star >= 1; $star--)
                        @php
                            $count = $ratingCounts[$star] ?? 0;
                            $pct = $totalReviews > 0 ? round(($count / $totalReviews) * 100, 1) : 0;
                        @endphp
                        <div class="flex items-center gap-3 text-xs">
                            <div class="w-16 shrink-0 flex items-center gap-1 font-bold text-slate-700">
                                <span>{{ $star }}</span>
                                <svg class="w-3.5 h-3.5 text-amber-400 fill-amber-400" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                <span class="text-[11px] font-normal text-slate-400">({{ $count }})</span>
                            </div>
                            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $star >= 4 ? 'bg-emerald-500' : ($star === 3 ? 'bg-amber-400' : 'bg-rose-500') }}"
                                    style="width: {{ $pct }}%"
                                ></div>
                            </div>
                            <div class="w-12 text-right font-semibold text-slate-600 tabular-nums">
                                {{ $pct }}%
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <form method="GET" action="{{ route('admin.platform-reviews.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label for="q" class="block text-[11px] font-bold text-slate-600 mb-1">Cari Pembeli atau No. Pesanan</label>
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Nama pembeli atau INV-..."
                        class="w-full text-xs rounded-xl border-slate-300 focus:border-primary focus:ring-primary"
                    >
                </div>

                <div>
                    <label for="rating" class="block text-[11px] font-bold text-slate-600 mb-1">Filter Rating</label>
                    <select id="rating" name="rating" class="w-full text-xs rounded-xl border-slate-300 focus:border-primary focus:ring-primary">
                        <option value="">Semua Rating</option>
                        @for ($s = 5; $s >= 1; $s--)
                            <option value="{{ $s }}" {{ (string) request('rating') === (string) $s ? 'selected' : '' }}>
                                {{ $s }} Bintang
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-[11px] font-bold text-slate-600 mb-1">Dari Tanggal</label>
                    <input
                        id="date_from"
                        type="date"
                        name="date_from"
                        value="{{ request('date_from') }}"
                        class="w-full text-xs rounded-xl border-slate-300 focus:border-primary focus:ring-primary"
                    >
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <label for="date_to" class="block text-[11px] font-bold text-slate-600 mb-1">Sampai Tanggal</label>
                        <input
                            id="date_to"
                            type="date"
                            name="date_to"
                            value="{{ request('date_to') }}"
                            class="w-full text-xs rounded-xl border-slate-300 focus:border-primary focus:ring-primary"
                        >
                    </div>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-[#172554] text-white text-xs font-bold rounded-xl shadow-sm transition shrink-0">
                        Filter
                    </button>
                    @if(request()->hasAny(['q', 'rating', 'date_from', 'date_to']))
                        <a href="{{ route('admin.platform-reviews.index') }}" class="px-3 py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold rounded-xl transition shrink-0">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Ulasan Pengalaman -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($reviews->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] font-bold">
                            <tr>
                                <th class="px-4 py-3 text-left">No.</th>
                                <th class="px-4 py-3 text-left">Nama Pembeli</th>
                                <th class="px-4 py-3 text-left">Nomor Pesanan</th>
                                <th class="px-4 py-3 text-left">Rating</th>
                                <th class="px-4 py-3 text-left">Kategori Pengalaman</th>
                                <th class="px-4 py-3 text-left">Isi Ulasan</th>
                                <th class="px-4 py-3 text-left">Tanggal Ulasan</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($reviews as $index => $review)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-4 py-3.5 font-semibold text-slate-500">
                                        {{ $reviews->firstItem() + $index }}
                                    </td>
                                    <td class="px-4 py-3.5 font-bold text-slate-900">
                                        {{ $review->user->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-primary font-semibold">
                                        #{{ $review->order->invoice_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <svg class="w-3.5 h-3.5 text-amber-400 fill-amber-400" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                            <span>{{ $review->rating }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 max-w-[220px]">
                                        @if (!empty($review->feedback_tags))
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($review->feedback_tags as $tag)
                                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-primary border border-blue-100 text-[10px] font-semibold">
                                                        {{ $tag }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-slate-400 italic">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 max-w-xs text-slate-700">
                                        @if ($review->comment)
                                            <p class="line-clamp-2">{{ $review->comment }}</p>
                                        @else
                                            <span class="text-slate-400 italic">Tidak ada komentar</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-500">
                                        {{ $review->created_at->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.platform-reviews.show', $review->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-slate-700 font-bold transition">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($reviews->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $reviews->links() }}
                    </div>
                @endif
            @else
                <div class="p-12 text-center">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">Belum ada ulasan pengalaman</h3>
                    <p class="text-xs text-slate-500 mt-1">Ulasan pengalaman berbelanja dari pembeli akan tampil di sini.</p>
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
