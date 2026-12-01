<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-800 leading-tight">
            {{ __('Pesan & Chat Toko') }}
        </h2>
    </x-slot>

    <div class="py-4 sm:py-6 bg-neutral-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-2xl shadow-sm border border-neutral-200 overflow-hidden flex flex-col md:flex-row h-[calc(100dvh-10.5rem)] min-h-[420px] max-h-[700px]"
                 x-data="buyerChatManager({
                     activeConvId: {{ $activeConversation ? $activeConversation->id : 'null' }},
                     initialMessages: {{ Js::from($activeMessages->map(function($msg) use ($activeConversation) {
                         return [
                             'id' => $msg->id,
                             'type' => $msg->message_type,
                             'sender_type' => ($activeConversation && $msg->sender_id === $activeConversation->buyer_id) ? 'buyer' : 'seller',
                             'is_mine' => $msg->sender_id === Auth::id(),
                             'message' => $msg->body,
                             'attachment_url' => $msg->attachment_path ? route('chat.attachment', $msg->id) : null,
                             'attachment_name' => basename($msg->attachment_path ?? ''),
                             'product' => $msg->product ? [
                                 'id' => $msg->product->id,
                                 'name' => $msg->product->name,
                                 'price' => $msg->product->price,
                                 'formatted_price' => 'Rp ' . number_format($msg->product->price, 0, ',', '.'),
                                 'image' => $msg->product->primary_image_url ?? $msg->product->image_url ?? asset('images/placeholder-product.png'),
                                 'url' => route('products.show', $msg->product->slug ?? $msg->product->id),
                             ] : null,
                             'order' => $msg->order ? [
                                 'id' => $msg->order->id,
                                 'order_number' => $msg->order->invoice_number,
                                 'total_amount' => $msg->order->total_amount,
                                 'formatted_total' => 'Rp ' . number_format($msg->order->total_amount, 0, ',', '.'),
                                 'status' => $msg->order->status,
                                 'url' => route('orders.show', $msg->order->id),
                             ] : null,
                             'read_at' => $msg->read_at ? $msg->read_at->format('H:i') : null,
                             'created_at' => $msg->created_at->format('H:i'),
                         ];
                     })) }},
                     contextProduct: {{ $contextProduct ? Js::from([
                         'id' => $contextProduct->id,
                         'name' => $contextProduct->name,
                         'formatted_price' => 'Rp ' . number_format($contextProduct->price, 0, ',', '.'),
                         'image' => $contextProduct->primary_image_url ?? $contextProduct->image_url ?? asset('images/placeholder-product.png'),
                     ]) : 'null' }},
                     contextOrder: {{ $contextOrder ? Js::from([
                         'id' => $contextOrder->id,
                         'order_number' => $contextOrder->invoice_number,
                         'formatted_total' => 'Rp ' . number_format($contextOrder->total_amount, 0, ',', '.'),
                         'status' => $contextOrder->status,
                     ]) : 'null' }},
                     routes: {
                         send: '{{ $activeConversation ? route('chat.send', $activeConversation->id) : '' }}',
                         messages: '{{ $activeConversation ? route('chat.messages', $activeConversation->id) : '' }}',
                         read: '{{ $activeConversation ? route('chat.read', $activeConversation->id) : '' }}',
                     }
                 })"
                 x-init="initChat()">

                <!-- SIDEBAR LIST PERCAKAPAN -->
                <div class="w-full md:w-80 lg:w-96 border-r border-neutral-200 flex flex-col bg-white flex-1 md:flex-none min-h-0"
                     :class="{ 'hidden md:flex': activeConvId !== null && mobileShowChat }">
                    <div class="p-4 border-b border-neutral-200 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-2">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <h3 class="font-bold text-neutral-900 text-lg">Semua Chat</h3>
                        </div>
                        <span class="text-xs bg-emerald-100 text-emerald-800 font-semibold px-2 py-0.5 rounded-full">
                            {{ $conversations->count() }} Toko
                        </span>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto divide-y divide-neutral-100">
                        @forelse($conversations as $conv)
                            @php
                                $unreadCount = $conv->unreadCountFor('buyer');
                                $isActive = $activeConversation && $activeConversation->id === $conv->id;
                            @endphp
                            <a href="{{ route('chat.index', ['conversation_id' => $conv->id]) }}"
                               class="flex items-start gap-3 p-4 hover:bg-neutral-50 transition-colors duration-150 {{ $isActive ? 'bg-emerald-50/70 border-l-4 border-emerald-600' : '' }}"
                               @click="selectConversation({{ $conv->id }})">
                                <div class="relative shrink-0">
                                    <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-base border border-emerald-200 overflow-hidden">
                                        @if ($conv->store?->logo_url)
                                            <img src="{{ $conv->store->logo_url }}" alt="{{ $conv->store->name }}" class="w-full h-full object-cover">
                                        @else
                                            {{ strtoupper(substr($conv->store->name ?? 'T', 0, 1)) }}
                                        @endif
                                    </div>
                                    @if($unreadCount > 0)
                                        <span class="absolute -top-1 -right-1 bg-rose-500 text-white text-[11px] font-bold rounded-full h-5 min-w-[20px] px-1 flex items-center justify-center border-2 border-white">
                                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1">
                                        <h4 class="text-sm font-semibold text-neutral-900 truncate">
                                            {{ $conv->store->name }}
                                        </h4>
                                        <span class="text-[11px] text-neutral-400">
                                            {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : '' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-neutral-500 truncate {{ $unreadCount > 0 ? 'font-semibold text-neutral-800' : '' }}">
                                        @if($conv->latestMessage)
                                            @if(filled($conv->latestMessage->body))
                                                {{ $conv->latestMessage->body }}
                                            @elseif($conv->latestMessage->message_type === 'image')
                                                📷 Foto
                                            @elseif($conv->latestMessage->message_type === 'product')
                                                🛍️ [Produk] {{ $conv->latestMessage->product->name ?? 'Produk' }}
                                            @elseif($conv->latestMessage->message_type === 'order')
                                                📦 [Pesanan] #{{ $conv->latestMessage->order->invoice_number ?? '' }}
                                            @else
                                                Pesan baru
                                            @endif
                                        @else
                                            Belum ada pesan
                                        @endif
                                    </p>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-neutral-400">
                                <svg class="w-12 h-12 mx-auto mb-3 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <p class="text-sm font-medium text-neutral-600">Belum ada percakapan</p>
                                <p class="text-xs text-neutral-400 mt-1">Mulai chat dengan penjual dari halaman detail produk atau toko.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- MAIN AREA CHAT -->
                <div class="flex-1 flex flex-col min-h-0 bg-neutral-50/50"
                     :class="{ 'hidden md:flex': activeConvId === null, 'flex': activeConvId !== null }">
                    @if($activeConversation)
                        <!-- HEADER CHAT -->
                        <div class="px-4 sm:px-6 py-3.5 bg-white border-b border-neutral-200 flex items-center justify-between shrink-0">
                            <div class="flex items-center gap-3">
                                <button type="button"
                                        @click="mobileShowChat = false; window.dispatchEvent(new CustomEvent('toggle-mobile-bottom-nav', { detail: { hidden: false } }))"
                                        aria-label="Kembali ke daftar percakapan"
                                        class="md:hidden text-neutral-500 hover:text-neutral-700 p-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm border border-emerald-200 overflow-hidden">
                                    @if ($activeConversation->store?->logo_url)
                                        <img src="{{ $activeConversation->store->logo_url }}" alt="{{ $activeConversation->store->name }}" class="w-full h-full object-cover">
                                    @else
                                        {{ strtoupper(substr($activeConversation->store->name ?? 'T', 0, 1)) }}
                                    @endif
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-bold text-neutral-900 text-base">
                                            {{ $activeConversation->store->name }}
                                        </h3>
                                        <a href="{{ route('stores.show', $activeConversation->store->slug ?? $activeConversation->store->id) }}"
                                           target="_blank"
                                           class="text-xs text-emerald-600 hover:underline inline-flex items-center gap-0.5">
                                            Kunjungi Toko
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                        </a>
                                    </div>
                                    <p class="text-xs text-neutral-500">
                                        Respon cepat dan layanan bantuan langsung penjual
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- CONTEXT BANNER ATAS (JIKA ADA KONTEKS PRODUK ATAU PESANAN DARI MULAI CHAT) -->
                        <template x-if="contextProduct">
                            <div class="bg-emerald-50 border-b border-emerald-200 px-6 py-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <img :src="contextProduct.image" class="w-10 h-10 object-cover rounded-lg border border-emerald-200">
                                    <div class="text-xs">
                                        <span class="text-emerald-700 font-semibold block">Tanya seputar produk ini:</span>
                                        <span class="font-medium text-neutral-800" x-text="contextProduct.name"></span>
                                        <span class="font-bold text-emerald-600 ml-1" x-text="contextProduct.formatted_price"></span>
                                    </div>
                                </div>
                                <button type="button" @click="contextProduct = null" class="text-xs text-neutral-400 hover:text-neutral-600">
                                    &times; Batal lampirkan
                                </button>
                            </div>
                        </template>

                        <template x-if="contextOrder">
                            <div class="bg-blue-50 border-b border-blue-200 px-6 py-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center font-bold text-xs">
                                        ORD
                                    </div>
                                    <div class="text-xs">
                                        <span class="text-blue-700 font-semibold block">Tanya seputar pesanan:</span>
                                        <span class="font-medium text-neutral-800" x-text="'#' + contextOrder.order_number"></span>
                                        <span class="font-bold text-blue-600 ml-1" x-text="contextOrder.formatted_total"></span>
                                    </div>
                                </div>
                                <button type="button" @click="contextOrder = null" class="text-xs text-neutral-400 hover:text-neutral-600">
                                    &times; Batal lampirkan
                                </button>
                            </div>
                        </template>

                        <!-- LIST PESAN (CHAT BUBBLE CONTAINER) -->
                        <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 space-y-4" id="chat-messages-container" x-ref="messagesContainer">
                            <template x-for="msg in messages" :key="msg.id">
                                <div class="flex flex-col" :class="msg.is_mine ? 'items-end' : 'items-start'">
                                    <!-- KARTU KONTEKS PRODUK DALAM BUBBLE -->
                                    <template x-if="msg.product">
                                        <a :href="msg.product.url" target="_blank"
                                           class="mb-1.5 max-w-sm flex items-center gap-3 p-2.5 rounded-xl border bg-white shadow-sm hover:border-emerald-300 transition-all">
                                            <img :src="msg.product.image" class="w-12 h-12 object-cover rounded-lg border">
                                            <div class="text-xs min-w-0 flex-1">
                                                <div class="font-semibold text-neutral-800 truncate" x-text="msg.product.name"></div>
                                                <div class="text-emerald-600 font-bold mt-0.5" x-text="msg.product.formatted_price"></div>
                                                <span class="text-[10px] text-blue-600 inline-flex items-center gap-0.5 mt-0.5">
                                                    Lihat Detail Produk &rarr;
                                                </span>
                                            </div>
                                        </a>
                                    </template>

                                    <!-- KARTU KONTEKS PESANAN DALAM BUBBLE -->
                                    <template x-if="msg.order">
                                        <a :href="msg.order.url"
                                           class="mb-1.5 max-w-sm p-3 rounded-xl border bg-white shadow-sm hover:border-blue-300 transition-all">
                                            <div class="flex items-center justify-between gap-3 text-xs border-b pb-1.5 mb-1.5">
                                                <span class="font-bold text-neutral-800" x-text="'Pesanan #' + msg.order.order_number"></span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-neutral-100 text-neutral-700" x-text="msg.order.status"></span>
                                            </div>
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="text-neutral-500">Total Belanja:</span>
                                                <span class="font-bold text-emerald-600" x-text="msg.order.formatted_total"></span>
                                            </div>
                                        </a>
                                    </template>

                                    <!-- BUBBLE UTAMA (TEKS / GAMBAR) -->
                                    <div class="max-w-[75%] md:max-w-md rounded-2xl p-3.5 shadow-sm"
                                         :class="msg.is_mine ? 'bg-emerald-600 text-white rounded-br-none' : 'bg-white text-neutral-900 border border-neutral-200 rounded-bl-none'">

                                        <!-- LAMPIRAN FOTO -->
                                        <template x-if="msg.attachment_url">
                                            <div class="mb-2 rounded-lg overflow-hidden border border-black/10">
                                                <a :href="msg.attachment_url" target="_blank" class="block cursor-pointer">
                                                    <img :src="msg.attachment_url" class="max-h-60 w-full object-cover hover:opacity-95 transition">
                                                </a>
                                            </div>
                                        </template>

                                        <!-- TEKS PESAN -->
                                        <template x-if="msg.message">
                                            <p class="text-sm whitespace-pre-wrap break-words" x-text="msg.message"></p>
                                        </template>

                                        <!-- TIMESTAMP & STATUS BACA -->
                                        <div class="flex items-center justify-end gap-1 mt-1 text-[10px]"
                                             :class="msg.is_mine ? 'text-emerald-100' : 'text-neutral-400'">
                                            <span x-text="msg.created_at"></span>
                                            <template x-if="msg.is_mine">
                                                <span>
                                                    <template x-if="msg.read_at">
                                                        <svg class="w-3.5 h-3.5 inline text-sky-200" fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" />
                                                        </svg>
                                                    </template>
                                                    <template x-if="!msg.read_at">
                                                        <svg class="w-3.5 h-3.5 inline text-emerald-200" fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" />
                                                        </svg>
                                                    </template>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="messages.length === 0" class="h-full flex flex-col items-center justify-center text-neutral-400 py-16">
                                <svg class="w-12 h-12 mb-2 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <p class="text-sm font-medium text-neutral-600">Belum ada pesan di percakapan ini</p>
                                <p class="text-xs text-neutral-400 mt-1">Kirim pesan pertama Anda ke penjual sekarang.</p>
                            </div>
                        </div>

                        <!-- INPUT FORM CHAT -->
                        <div class="p-3 sm:p-4 bg-white border-t border-neutral-200 shrink-0">
                            <!-- PREVIEW ATTACHMENT JIKA DIPILIH -->
                            <div x-show="attachmentPreview" class="mb-3 p-2 bg-neutral-100 rounded-lg flex items-center justify-between w-fit gap-3 border border-neutral-200" style="display: none;">
                                <img :src="attachmentPreview" class="w-12 h-12 object-cover rounded">
                                <div class="text-xs">
                                    <span class="font-medium text-neutral-700 block truncate max-w-[150px]" x-text="attachmentName"></span>
                                    <span class="text-neutral-400">Siap dikirim</span>
                                </div>
                                <button type="button" @click="clearAttachment()" class="text-rose-500 hover:text-rose-700 font-bold text-sm px-1">
                                    &times;
                                </button>
                            </div>

                            <form @submit.prevent="submitMessage()" class="flex items-end gap-2">
                                <!-- ATTACHMENT BUTTON -->
                                <div>
                                    <label class="cursor-pointer p-2.5 rounded-xl text-neutral-500 hover:text-emerald-600 hover:bg-neutral-100 transition inline-flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <input type="file"
                                               accept="image/jpeg,image/png,image/webp"
                                               class="hidden"
                                               @change="handleAttachmentChange($event)"
                                               x-ref="fileInput">
                                    </label>
                                </div>

                                <!-- TEXT INPUT AREA -->
                                <div class="flex-1">
                                    <textarea
                                        x-model="textMessage"
                                        @keydown.enter.exact.prevent="submitMessage()"
                                        rows="1"
                                        placeholder="Ketik pesan Anda di sini... (Tekan Enter untuk mengirim)"
                                        class="w-full text-sm rounded-xl border-neutral-300 focus:border-emerald-500 focus:ring-emerald-500 resize-none py-2.5 px-3.5 max-h-32"></textarea>
                                </div>

                                <!-- SEND BUTTON -->
                                <button type="submit"
                                        :disabled="isSending || (textMessage.trim() === '' && !attachmentFile && !contextProduct && !contextOrder)"
                                        class="bg-emerald-600 text-white p-2.5 rounded-xl hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center justify-center shrink-0">
                                    <template x-if="!isSending">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                        </svg>
                                    </template>
                                    <template x-if="isSending">
                                        <svg class="animate-spin w-6 h-6 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </template>
                                </button>
                            </form>
                        </div>
                    @else
                        <!-- STATE KETIKA BELUM ADA TOKO / CHAT TERPILIH -->
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 text-neutral-400">
                            <div class="w-16 h-16 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-400 mb-4 border border-neutral-200">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                            </div>
                            <h3 class="font-bold text-neutral-700 text-lg">Pilih Percakapan</h3>
                            <p class="text-sm text-neutral-500 max-w-sm mt-1">
                                Pilih salah satu toko dari daftar di sebelah kiri untuk melihat pesan atau memulai percakapan baru.
                            </p>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC DENGAN ALPINES / FETCH API -->
    @push('scripts')
    <script>
        function buyerChatManager(config) {
            return {
                activeConvId: config.activeConvId,
                messages: config.initialMessages || [],
                contextProduct: config.contextProduct,
                contextOrder: config.contextOrder,
                routes: config.routes,
                textMessage: '',
                attachmentFile: null,
                attachmentPreview: null,
                attachmentName: '',
                isSending: false,
                isPolling: false,
                pollingTimer: null,
                pollingFailures: 0,
                mobileShowChat: true,
                userScrolledUp: false,

                initChat() {
                    window.dispatchEvent(new CustomEvent('toggle-mobile-bottom-nav', {
                        detail: { hidden: Boolean(this.activeConvId && this.mobileShowChat) }
                    }));
                    this.scrollToBottom();

                    const container = this.$refs.messagesContainer;
                    if (container) {
                        container.addEventListener('scroll', () => {
                            const threshold = 100;
                            const isAtBottom = container.scrollHeight - container.scrollTop - container.clientHeight < threshold;
                            this.userScrolledUp = !isAtBottom;
                        });
                    }

                    if (this.activeConvId) {
                        this.startPolling();
                    }

                    // Visibility listener untuk menghemat resource saat tab background
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            this.stopPolling();
                        } else if (this.activeConvId) {
                            this.pollingFailures = 0;
                            this.startPolling();
                        }
                    });
                },

                startPolling() {
                    this.stopPolling();
                    const interval = Math.min(5000 * Math.pow(1.5, this.pollingFailures), 30000);
                    this.pollingTimer = setInterval(() => {
                        this.fetchNewMessages();
                    }, interval);
                },

                stopPolling() {
                    if (this.pollingTimer) {
                        clearInterval(this.pollingTimer);
                        this.pollingTimer = null;
                    }
                },

                selectConversation(convId) {
                    this.activeConvId = convId;
                    this.mobileShowChat = true;
                    this.userScrolledUp = false;
                    window.dispatchEvent(new CustomEvent('toggle-mobile-bottom-nav', {
                        detail: { hidden: true }
                    }));
                },

                scrollToBottom(force = true) {
                    this.$nextTick(() => {
                        const container = this.$refs.messagesContainer;
                        if (container && (force || !this.userScrolledUp)) {
                            container.scrollTop = container.scrollHeight;
                        }
                    });
                },

                handleAttachmentChange(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    if (file.size > 2 * 1024 * 1024) {
                        alert('Ukuran file maksimal 2MB.');
                        this.clearAttachment();
                        return;
                    }

                    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    if (!validTypes.includes(file.type)) {
                        alert('Format file harus berupa foto JPG, PNG, atau WEBP.');
                        this.clearAttachment();
                        return;
                    }

                    this.attachmentFile = file;
                    this.attachmentName = file.name;

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.attachmentPreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },

                clearAttachment() {
                    this.attachmentFile = null;
                    this.attachmentPreview = null;
                    this.attachmentName = '';
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                },

                async submitMessage() {
                    if (this.isSending) return;
                    if (this.textMessage.trim() === '' && !this.attachmentFile && !this.contextProduct && !this.contextOrder) return;

                    this.isSending = true;
                    const clientKey = 'idempotent-' + Date.now() + '-' + Math.random().toString(36).substring(2, 9);

                    const formData = new FormData();
                    formData.append('idempotency_key', clientKey);
                    if (this.textMessage.trim() !== '') {
                        formData.append('message', this.textMessage.trim());
                    }
                    if (this.attachmentFile) {
                        formData.append('attachment', this.attachmentFile);
                    }
                    if (this.contextProduct) {
                        formData.append('product_id', this.contextProduct.id);
                    }
                    if (this.contextOrder) {
                        formData.append('order_id', this.contextOrder.id);
                    }

                    try {
                        const response = await fetch(this.routes.send, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                            },
                            body: formData
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            if (!this.messages.some(m => m.id === data.message.id)) {
                                this.messages.push(data.message);
                            }
                            this.textMessage = '';
                            this.clearAttachment();
                            this.contextProduct = null;
                            this.contextOrder = null;
                            this.scrollToBottom(true);
                        } else {
                            alert(data.message || 'Gagal mengirim pesan.');
                        }
                    } catch (error) {
                        console.error('Error sending message:', error);
                        alert('Terjadi kesalahan koneksi saat mengirim pesan.');
                    } finally {
                        this.isSending = false;
                    }
                },

                async fetchNewMessages() {
                    if (!this.routes.messages || this.isPolling) return;
                    this.isPolling = true;

                    const lastMsgId = this.messages.length > 0 ? this.messages[this.messages.length - 1].id : 0;
                    const url = `${this.routes.messages}?after_id=${lastMsgId}`;

                    try {
                        const response = await fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                            }
                        });

                        if (response.ok) {
                            const data = await response.json();
                            this.pollingFailures = 0;
                            if (data.success && data.messages && data.messages.length > 0) {
                                // Tambahkan pesan baru yang belum ada
                                data.messages.forEach(newMsg => {
                                    if (!this.messages.some(m => m.id === newMsg.id)) {
                                        this.messages.push(newMsg);
                                    }
                                });
                                this.scrollToBottom(false);
                            }
                        } else {
                            this.pollingFailures++;
                            this.startPolling();
                        }
                    } catch (error) {
                        console.error('Polling error:', error);
                        this.pollingFailures++;
                        this.startPolling();
                    } finally {
                        this.isPolling = false;
                    }
                }
            };
        }
    </script>
    @endpush
</x-app-layout>
