<x-seller-layout>
    <x-slot name="header">
        Pengaturan Akun
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-8">
            <div class="mb-6 pb-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Keamanan Akun Penjual</p>
                    <p class="text-sm text-slate-600 mt-0.5">{{ $user->email }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    Penjual
                </span>
            </div>

            <div class="max-w-xl">
                @include('profile.partials.update-password-form', ['cancelUrl' => route('seller.dashboard')])
            </div>
        </div>
    </div>
</x-seller-layout>
