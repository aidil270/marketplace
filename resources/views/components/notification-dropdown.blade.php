@props(['align' => 'right', 'buttonClass' => '', 'iconColor' => 'currentColor'])

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <!-- Tombol Lonceng Notifikasi -->
    <button 
        type="button" 
        @click="open = !open" 
        class="relative p-2 rounded-xl transition flex items-center justify-center focus:outline-none {{ $buttonClass ?: 'text-white hover:text-sky-300 hover:bg-white/10' }}"
        title="Notifikasi" 
        aria-label="Notifikasi"
    >
        <svg class="w-5 h-5" fill="none" stroke="{{ $iconColor }}" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>

        @if (($unreadNotificationsCount ?? 0) > 0)
            <span class="absolute top-1 right-1 bg-tertiary text-slate-900 text-[10px] font-black rounded-full h-4 min-w-[1rem] px-1 flex items-center justify-center shadow-sm tabular-price animate-pulse">
                {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
            </span>
        @endif
    </button>

    <!-- Panel Dropdown Notifikasi -->
    <div 
        x-show="open" 
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 overflow-hidden text-slate-800"
    >
        <!-- Header Dropdown -->
        <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h4 class="font-bold text-xs uppercase tracking-wider text-slate-900 font-heading">Notifikasi</h4>
                @if (($unreadNotificationsCount ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-secondary border border-sky-200 tabular-price">
                        {{ $unreadNotificationsCount }} baru
                    </span>
                @endif
            </div>

            @if (($unreadNotificationsCount ?? 0) > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="text-[11px] font-bold text-secondary hover:text-primary transition">
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>

        <!-- Daftar 5 Notifikasi Terbaru -->
        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-xs">
            @forelse ($latestNotifications ?? [] as $notification)
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="w-full">
                    @csrf
                    <button type="submit" class="w-full text-left p-3.5 flex items-start gap-3 hover:bg-slate-50 transition block {{ $notification->unread() ? 'bg-sky-50/40' : '' }}">
                        <!-- Ikon Indikator Tipe -->
                        <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center 
                            @switch($notification->data['type'] ?? 'info')
                                @case('success') bg-emerald-50 text-emerald-600 border border-emerald-200 @break
                                @case('danger') bg-rose-50 text-rose-600 border border-rose-200 @break
                                @case('warning') bg-amber-50 text-amber-600 border border-amber-200 @break
                                @default bg-sky-50 text-secondary border border-sky-200
                            @endswitch
                        ">
                            @switch($notification->data['icon'] ?? '')
                                @case('shopping-bag')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    @break
                                @case('truck')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                                    @break
                                @case('star')
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @break
                                @case('store')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    @break
                                @case('x-circle')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @break
                                @case('alert-circle')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    @break
                                @case('chat-alt')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    @break
                                @default
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endswitch
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1">
                                <h5 class="font-bold text-slate-900 truncate {{ $notification->unread() ? 'font-extrabold' : '' }}">
                                    {{ $notification->data['title'] ?? 'Pemberitahuan' }}
                                </h5>
                                @if ($notification->unread())
                                    <span class="w-1.5 h-1.5 rounded-full bg-secondary shrink-0"></span>
                                @endif
                            </div>
                            <p class="text-slate-600 line-clamp-2 mt-0.5 text-[11px] leading-relaxed">
                                {{ $notification->data['message'] ?? '' }}
                            </p>
                            <span class="text-[10px] text-slate-400 mt-1 block">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </button>
                </form>
            @empty
                <div class="p-8 text-center text-slate-400">
                    <svg class="w-8 h-8 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <p class="text-xs font-semibold">Belum ada notifikasi baru</p>
                </div>
            @endforelse
        </div>

        <!-- Footer Dropdown -->
        <div class="px-4 py-2 border-t border-slate-100 bg-slate-50 text-center">
            <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-primary hover:text-primary-hover transition block py-0.5">
                Lihat Semua Notifikasi &rarr;
            </a>
        </div>
    </div>
</div>
