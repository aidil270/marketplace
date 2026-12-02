<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight font-heading">
            {{ __('Profil Akun Saya') }}
        </h2>
    </x-slot>

    <div class="py-8 pb-24 md:pb-8 bg-surface min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Navigasi Profil & Alamat -->
            <div class="flex flex-wrap items-center gap-4 border-b border-slate-200 pb-2 text-sm font-semibold max-w-4xl">
                <a href="{{ route('profile.edit') }}" class="text-primary border-b-2 border-primary py-1 font-bold">
                    Profil Akun
                </a>
                <a href="#keamanan-akun" class="text-slate-600 hover:text-primary transition py-1">
                    Keamanan Akun
                </a>
                <a href="{{ route('addresses.index') }}" class="text-slate-600 hover:text-primary transition py-1">
                    Daftar Alamat Pengiriman
                </a>
                <a href="{{ route('orders.index') }}" class="text-slate-600 hover:text-primary transition py-1">
                    Pesanan Saya
                </a>
            </div>

            <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl max-w-4xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl max-w-4xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl max-w-4xl">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
