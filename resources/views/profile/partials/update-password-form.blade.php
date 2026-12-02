<section
    id="keamanan-akun"
    x-data="{
        showCurrent: false,
        showNew: false,
        showConfirm: false,
        newPassword: '',
        confirmPassword: '',
        submitting: false,
        get hasMinLength() { return this.newPassword.length >= 8; },
        get hasUpper() { return /[A-Z]/.test(this.newPassword); },
        get hasLower() { return /[a-z]/.test(this.newPassword); },
        get hasNumber() { return /[0-9]/.test(this.newPassword); },
        get hasSymbol() { return /[^A-Za-z0-9]/.test(this.newPassword); },
        get score() {
            let s = 0;
            if (this.hasMinLength) s++;
            if (this.hasUpper) s++;
            if (this.hasLower) s++;
            if (this.hasNumber) s++;
            if (this.hasSymbol) s++;
            return s;
        },
        get strengthLabel() {
            if (!this.newPassword) return 'Belum diisi';
            if (this.score <= 2) return 'Lemah';
            if (this.score === 3) return 'Sedang';
            if (this.score === 4) return 'Kuat';
            return 'Sangat Kuat';
        },
        get strengthColor() {
            if (!this.newPassword) return 'bg-slate-200';
            if (this.score <= 2) return 'bg-rose-500';
            if (this.score === 3) return 'bg-amber-500';
            if (this.score === 4) return 'bg-sky-500';
            return 'bg-emerald-600';
        },
        get strengthTextColor() {
            if (!this.newPassword) return 'text-slate-600';
            if (this.score <= 2) return 'text-rose-700';
            if (this.score === 3) return 'text-amber-700';
            if (this.score === 4) return 'text-sky-700';
            return 'text-emerald-700';
        },
        resetForm() {
            this.newPassword = '';
            this.confirmPassword = '';
            this.showCurrent = false;
            this.showNew = false;
            this.showConfirm = false;
            this.$refs.passwordForm?.reset();
        }
    }"
>
    <header class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-slate-900 font-heading">
                Ganti Password
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                Perbarui password Anda untuk menjaga keamanan akun.
            </p>
        </div>
    </header>

    @if (session('status') === 'password-updated' || session('success'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="status"
            class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
        >
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') ?? 'Password berhasil diperbarui.' }}</span>
            </div>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 p-1" aria-label="Tutup pesan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    <form
        x-ref="passwordForm"
        method="POST"
        action="{{ route('password.update') }}"
        @submit="submitting = true"
        class="mt-6 space-y-5"
    >
        @csrf
        @method('PUT')

        {{-- Password saat ini --}}
        <div>
            <label for="update_password_current_password" class="block text-sm font-semibold text-slate-800 mb-1.5">
                Password Saat Ini
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <input
                    id="update_password_current_password"
                    name="current_password"
                    :type="showCurrent ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    placeholder="Masukkan password saat ini"
                    class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition"
                />
                <button
                    type="button"
                    @click="showCurrent = !showCurrent"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800 focus:outline-none"
                    :aria-label="showCurrent ? 'Sembunyikan password saat ini' : 'Tampilkan password saat ini'"
                >
                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
            @if ($errors->updatePassword->has('current_password'))
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $errors->updatePassword->first('current_password') }}</p>
            @endif
        </div>

        {{-- Password baru --}}
        <div>
            <label for="update_password_password" class="block text-sm font-semibold text-slate-800 mb-1.5">
                Password Baru
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <input
                    id="update_password_password"
                    name="password"
                    x-model="newPassword"
                    :type="showNew ? 'text' : 'password'"
                    autocomplete="new-password"
                    required
                    placeholder="Minimal 8 karakter"
                    class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition"
                />
                <button
                    type="button"
                    @click="showNew = !showNew"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800 focus:outline-none"
                    :aria-label="showNew ? 'Sembunyikan password baru' : 'Tampilkan password baru'"
                >
                    <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
            @if ($errors->updatePassword->has('password'))
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $errors->updatePassword->first('password') }}</p>
            @endif

            {{-- Indikator kekuatan & persyaratan password --}}
            <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-700">Kekuatan Password</span>
                    <span class="font-bold" :class="strengthTextColor" x-text="strengthLabel"></span>
                </div>
                <div class="grid grid-cols-5 gap-1.5" aria-hidden="true">
                    <template x-for="i in 5" :key="i">
                        <div class="h-1.5 rounded-full transition-colors duration-200" :class="score >= i ? strengthColor : 'bg-slate-200'"></div>
                    </template>
                </div>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1 text-xs">
                    <li class="flex items-center gap-1.5" :class="hasMinLength ? 'text-emerald-700 font-medium' : 'text-slate-600'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full" :class="hasMinLength ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                        Minimal 8 karakter
                    </li>
                    <li class="flex items-center gap-1.5" :class="hasUpper ? 'text-emerald-700 font-medium' : 'text-slate-600'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full" :class="hasUpper ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                        Mengandung huruf besar (A-Z)
                    </li>
                    <li class="flex items-center gap-1.5" :class="hasLower ? 'text-emerald-700 font-medium' : 'text-slate-600'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full" :class="hasLower ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                        Mengandung huruf kecil (a-z)
                    </li>
                    <li class="flex items-center gap-1.5" :class="hasNumber ? 'text-emerald-700 font-medium' : 'text-slate-600'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full" :class="hasNumber ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                        Mengandung angka (0-9)
                    </li>
                    <li class="flex items-center gap-1.5 sm:col-span-2" :class="hasSymbol ? 'text-emerald-700 font-medium' : 'text-slate-600'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full" :class="hasSymbol ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                        Penggunaan simbol disarankan (!@#$%^&*)
                    </li>
                </ul>
            </div>
        </div>

        {{-- Konfirmasi password baru --}}
        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-semibold text-slate-800 mb-1.5">
                Konfirmasi Password Baru
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <input
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    x-model="confirmPassword"
                    :type="showConfirm ? 'text' : 'password'"
                    autocomplete="new-password"
                    required
                    placeholder="Ulangi password baru"
                    class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition"
                />
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800 focus:outline-none"
                    :aria-label="showConfirm ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                >
                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
            @if ($errors->updatePassword->has('password_confirmation'))
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $errors->updatePassword->first('password_confirmation') }}</p>
            @endif
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
            @isset($cancelUrl)
                <a
                    href="{{ $cancelUrl }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Batal
                </a>
            @else
                <button
                    type="button"
                    @click="resetForm()"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Batal
                </button>
            @endisset

            <button
                type="submit"
                :disabled="submitting"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-primary hover:bg-[#172554] px-6 py-2.5 text-sm font-bold text-white shadow-sm disabled:opacity-60 disabled:cursor-not-allowed transition"
            >
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Password'">Simpan Password</span>
            </button>
        </div>
    </form>
</section>
