@props(['order'])

@php
    $shouldShowModal = session('show_platform_review_modal', false)
        && $order->status === 'completed'
        && ! $order->platformReview;
@endphp

@if ($order->status === 'completed' && ! $order->platformReview)
    <div
        x-data="platformReviewModal({
            initiallyOpen: {{ $shouldShowModal ? 'true' : 'false' }},
            submitUrl: '{{ route('platform-reviews.store', $order->id) }}',
            csrfToken: '{{ csrf_token() }}',
            homeUrl: '{{ route('home') }}',
            ratingLabels: {{ Js::from(\App\Models\PlatformReview::RATING_LABELS) }},
            allowedTags: {{ Js::from(\App\Models\PlatformReview::ALLOWED_TAGS) }}
        })"
        x-show="open"
        x-cloak
        @keydown.escape.window="if (!submitted) open = false"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="platform-review-title"
    >
        <!-- Backdrop -->
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="if (!submitted) open = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"
        ></div>

        <!-- Modal / Mobile Bottom Sheet Panel -->
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
            class="relative w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl border border-slate-200 max-h-[90dvh] overflow-y-auto p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))]"
        >
            <!-- Form State -->
            <template x-if="!submitted">
                <div class="space-y-5">
                    <!-- Top Success Badge -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span>Ulasan produk berhasil dikirim!</span>
                        </div>
                        <button
                            type="button"
                            @click="open = false"
                            aria-label="Tutup dialog"
                            class="p-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Heading & Description -->
                    <div>
                        <h2 id="platform-review-title" class="text-lg sm:text-xl font-extrabold text-slate-900 font-heading">
                            Bagaimana pengalaman Anda bersama kami?
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1">
                            Pendapat Anda sangat berarti bagi kami untuk terus memberikan pengalaman belanja yang lebih baik.
                        </p>
                    </div>

                    <!-- Error Alert -->
                    <template x-if="errorMessage">
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700" x-text="errorMessage"></div>
                    </template>

                    <!-- Interactive 1-5 Star Rating -->
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 text-center space-y-2">
                        <div class="flex items-center justify-center gap-1.5 sm:gap-2">
                            <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                                <button
                                    type="button"
                                    @click="rating = star; errorMessage = ''"
                                    @mouseenter="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                    :aria-label="'Beri ' + star + ' bintang'"
                                    class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl transition-transform duration-150 hover:scale-110 active:scale-95 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                >
                                    <svg
                                        class="w-8 h-8 sm:w-9 sm:h-9 transition-colors"
                                        :class="(hoverRating || rating) >= star ? 'text-amber-400 fill-amber-400' : 'text-slate-300 fill-slate-200'"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                        <p
                            class="text-xs font-bold min-h-[1rem]"
                            :class="(hoverRating || rating) > 0 ? 'text-amber-600' : 'text-slate-400'"
                            x-text="(hoverRating || rating) > 0 ? ratingLabels[hoverRating || rating] : 'Pilih rating bintang (1 - 5)'"
                        ></p>
                    </div>

                    <!-- Multi-select Feedback Chips (Optional) -->
                    <div class="space-y-2">
                        <span class="block text-xs font-bold text-slate-700">
                            Apa yang paling berkesan? <span class="font-normal text-slate-400">(Opsional)</span>
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="tag in allowedTags" :key="tag">
                                <button
                                    type="button"
                                    @click="toggleTag(tag)"
                                    :aria-pressed="selectedTags.includes(tag) ? 'true' : 'false'"
                                    class="px-3 py-2 min-h-[38px] rounded-full text-xs font-semibold border transition"
                                    :class="selectedTags.includes(tag)
                                        ? 'bg-primary text-white border-primary shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:border-primary/40 hover:bg-blue-50/50'"
                                    x-text="tag"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <!-- Optional Comment Textarea -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="platform-review-comment" class="text-xs font-bold text-slate-700">
                                Ceritakan pengalaman Anda
                            </label>
                            <span
                                class="text-[11px] font-medium"
                                :class="comment.length >= maxComment ? 'text-rose-600 font-bold' : 'text-slate-400'"
                                x-text="comment.length + ' / ' + maxComment"
                            ></span>
                        </div>
                        <textarea
                            id="platform-review-comment"
                            x-model="comment"
                            maxlength="1000"
                            rows="3"
                            placeholder="Ceritakan pengalaman Anda selama berbelanja di TokoKu..."
                            class="w-full text-xs sm:text-sm rounded-xl border-slate-300 focus:border-primary focus:ring-primary text-slate-900 placeholder-slate-400 resize-none"
                        ></textarea>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col-reverse sm:flex-row items-center gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="open = false"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition"
                        >
                            Lewati untuk sekarang
                        </button>
                        <button
                            type="button"
                            @click="submit()"
                            :disabled="isSubmitting"
                            class="w-full sm:flex-1 min-h-[44px] px-5 py-2.5 rounded-xl bg-primary hover:bg-[#172554] disabled:opacity-60 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition flex items-center justify-center gap-2"
                        >
                            <span x-text="isSubmitting ? 'Mengirim...' : 'Kirim Ulasan'"></span>
                        </button>
                    </div>
                </div>
            </template>

            <!-- Thank You State -->
            <template x-if="submitted">
                <div class="py-4 text-center space-y-4">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 font-heading">
                            Terima kasih atas ulasan Anda!
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 max-w-sm mx-auto">
                            Masukan Anda membantu kami memberikan pengalaman berbelanja yang lebih baik. Sampai jumpa di pembelian berikutnya!
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5 pt-2">
                        <a
                            :href="homeUrl"
                            class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-primary hover:bg-[#172554] text-white text-xs font-bold uppercase tracking-wider shadow-sm transition flex items-center justify-center"
                        >
                            Kembali ke Beranda
                        </a>
                        <button
                            type="button"
                            @click="open = false"
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    @push('scripts')
    <script>
        function platformReviewModal(config) {
            return {
                open: config.initiallyOpen,
                submitted: false,
                rating: 0,
                hoverRating: 0,
                selectedTags: [],
                comment: '',
                maxComment: 1000,
                isSubmitting: false,
                errorMessage: '',
                ratingLabels: config.ratingLabels || {},
                allowedTags: config.allowedTags || [],
                homeUrl: config.homeUrl,

                toggleTag(tag) {
                    const idx = this.selectedTags.indexOf(tag);
                    if (idx >= 0) {
                        this.selectedTags.splice(idx, 1);
                    } else {
                        this.selectedTags.push(tag);
                    }
                },

                async submit() {
                    this.errorMessage = '';
                    if (!this.rating || this.rating < 1 || this.rating > 5) {
                        this.errorMessage = 'Silakan pilih rating pengalaman (1-5 bintang) terlebih dahulu.';
                        return;
                    }
                    if (this.comment.length > this.maxComment) {
                        this.errorMessage = 'Cerita pengalaman maksimal 1.000 karakter.';
                        return;
                    }

                    this.isSubmitting = true;
                    try {
                        const response = await fetch(config.submitUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                rating: this.rating,
                                feedback_tags: this.selectedTags,
                                comment: this.comment,
                            }),
                        });

                        const data = await response.json();
                        if (response.ok && data.success) {
                            this.submitted = true;
                        } else if (data.errors) {
                            const firstField = Object.keys(data.errors)[0];
                            this.errorMessage = data.errors[firstField][0] || data.message || 'Gagal mengirim ulasan pengalaman.';
                        } else {
                            this.errorMessage = data.message || 'Gagal mengirim ulasan pengalaman.';
                        }
                    } catch (err) {
                        this.errorMessage = 'Terjadi kesalahan koneksi. Silakan coba lagi.';
                    } finally {
                        this.isSubmitting = false;
                    }
                }
            };
        }
    </script>
    @endpush
@endif
