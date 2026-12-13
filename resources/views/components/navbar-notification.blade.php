@php
    $activeNotifRole = auth()->user()->isSeller() ? 'penjual' : 'pelanggan';
    $authUserId = auth()->id();
@endphp

<div class="relative inline-block"
     x-data="{
         open: false,
         loading: false,
         activeRole: @js($activeNotifRole),
         userId: @js($authUserId),
         unreadCount: 0,
         notifications: [],
         toast: null,
         toastTimeout: null,

         init() {
             this.fetchNotifications();
             this.listenEcho();
             this.requestNotificationPermission();
             setInterval(() => {
                 if (!document.hidden) {
                     this.fetchNotifications();
                 }
             }, 15000);
         },

         requestNotificationPermission() {
             if ('Notification' in window && Notification.permission === 'default') {
                 Notification.requestPermission().catch(() => {});
             }
         },

         playNotificationSound() {
             try {
                 const AudioCtx = window.AudioContext || window.webkitAudioContext;
                 if (!AudioCtx) return;
                 const ctx = new AudioCtx();
                 const now = ctx.currentTime;

                 const osc1 = ctx.createOscillator();
                 const gain1 = ctx.createGain();
                 osc1.type = 'sine';
                 osc1.frequency.setValueAtTime(587.33, now);
                 osc1.frequency.setValueAtTime(880, now + 0.1);
                 gain1.gain.setValueAtTime(0.15, now);
                 gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

                 osc1.connect(gain1);
                 gain1.connect(ctx.destination);
                 osc1.start(now);
                 osc1.stop(now + 0.35);
             } catch (e) {
                 // Abaikan jika browser memblokir autoplay audio sebelum interaksi user
             }
         },

         showBrowserNotification(item) {
             if (!('Notification' in window) || Notification.permission !== 'granted') return;
             try {
                 const notif = new Notification(item.title || 'Notifikasi Baru', {
                     body: item.message || '',
                     tag: String(item.id || Date.now()),
                 });
                 notif.onclick = () => {
                     window.focus();
                     if (item.url && item.url !== '#') {
                         window.location.href = item.url;
                     }
                     notif.close();
                 };
             } catch (e) {
                 console.error('Gagal menampilkan notifikasi perangkat:', e);
             }
         },

         async fetchNotifications() {
             this.loading = true;
             try {
                 const res = await fetch('{{ route('notifications.index') }}', {
                     headers: { 'Accept': 'application/json' }
                 });
                 if (res.ok) {
                     const data = await res.json();
                     this.notifications = data.notifications || [];
                     this.unreadCount = data.unread_count || 0;
                 }
             } catch (e) {
                 console.error('Gagal memuat notifikasi:', e);
             } finally {
                 this.loading = false;
             }
         },

         listenEcho() {
             if (typeof window.Echo === 'undefined') return;

             window.Echo.private(`App.Models.User.${this.userId}`)
                 .notification((notification) => {
                     if (notification.role === this.activeRole || notification.role === 'all') {
                         this.prependNotification(notification);
                     }
                 });

             window.Echo.channel('maintenance')
                 .listen('.maintenance.notification', (e) => {
                     this.prependNotification(e);
                 });
         },

         prependNotification(item) {
             const newItem = {
                 id: item.id || ('rt-' + Date.now()),
                 title: item.title || 'Notifikasi Baru',
                 message: item.message || '',
                 type: item.type || 'info',
                 role: item.role || 'all',
                 url: item.url || '#',
                 read_at: null,
                 created_at: item.created_at || new Date().toISOString(),
                 time_ago: 'Baru saja'
             };
             this.notifications.unshift(newItem);
             if (this.notifications.length > 15) {
                 this.notifications.pop();
             }
             this.unreadCount++;
             this.showToast(newItem);
             this.playNotificationSound();
             this.showBrowserNotification(newItem);
         },

         showToast(item) {
             this.toast = item;
             if (this.toastTimeout) clearTimeout(this.toastTimeout);
             this.toastTimeout = setTimeout(() => {
                 this.toast = null;
             }, 5000);
         },

         async openNotification(item) {
             if (!item.read_at && !String(item.id).startsWith('rt-')) {
                 try {
                     await fetch(`/notifications/${item.id}/read`, {
                         method: 'PATCH',
                         headers: {
                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                             'Accept': 'application/json'
                         }
                     });
                     item.read_at = new Date().toISOString();
                     this.unreadCount = Math.max(0, this.unreadCount - 1);
                 } catch (e) {
                     console.error(e);
                 }
             }
             if (item.url && item.url !== '#') {
                 window.location.href = item.url;
             }
         },

         async markOneAsRead(item) {
             if (!item || item.read_at) return;
             try {
                 const res = await fetch('/notifications/' + item.id + '/read', {
                     method: 'PATCH',
                     headers: {
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         'Accept': 'application/json'
                     }
                 });
                 if (res.ok) {
                     item.read_at = new Date().toISOString();
                     this.unreadCount = Math.max(0, this.unreadCount - 1);
                 }
             } catch (e) {
                 console.error(e);
             }
         },

         async markAllAsRead() {
             try {
                 const res = await fetch('{{ route('notifications.read_all') }}', {
                     method: 'POST',
                     headers: {
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         'Accept': 'application/json'
                     }
                 });
                 if (res.ok) {
                     this.notifications.forEach(n => n.read_at = n.read_at || new Date().toISOString());
                     this.unreadCount = 0;
                 }
             } catch (e) {
                 console.error(e);
             }
         }
     }"
     @click.outside="open = false">

    <!-- Tombol Lonceng Notifikasi -->
    <button type="button"
            @click="open = !open; if (open) fetchNotifications(); requestNotificationPermission()"
            class="relative min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-0 p-2.5 sm:p-2 text-slate-700 hover:text-blue-700 hover:bg-slate-100 rounded-full flex items-center justify-center transition shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            :aria-expanded="open.toString()"
            aria-label="Notifikasi">
        <x-icon name="bell" class="w-5 h-5" />
        <span x-show="unreadCount > 0"
              x-text="unreadCount > 99 ? '99+' : unreadCount"
              style="display: none;"
              class="absolute top-0.5 right-0.5 sm:-top-0.5 sm:-right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-600 text-white text-[10px] font-bold rounded-full ring-2 ring-white flex items-center justify-center">
        </span>
    </button>

    <!-- Dropdown Daftar Notifikasi -->
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         style="display: none;"
         class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 overflow-hidden">

        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/70">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full"
                      :class="activeRole === 'penjual' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'"
                      x-text="activeRole === 'penjual' ? 'Penjual' : 'Pembeli'">
                </span>
            </div>
            <button type="button"
                    x-show="unreadCount > 0"
                    @click="markAllAsRead()"
                    class="text-xs font-bold text-blue-600 hover:text-blue-700 cursor-pointer shrink-0">
                Tandai semua dibaca
            </button>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            <template x-if="loading && notifications.length === 0">
                <div class="p-6 text-center text-xs text-slate-400">Memuat notifikasi...</div>
            </template>

            <template x-if="!loading && notifications.length === 0">
                <div class="p-6 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada notifikasi</p>
                    <p class="text-xs text-slate-400 mt-1">Aktivitas terbaru akan muncul di sini.</p>
                </div>
            </template>

            <template x-for="item in notifications" :key="item.id">
                <div class="px-4 py-3 hover:bg-slate-50 transition flex items-start gap-3"
                     :class="!item.read_at ? 'bg-blue-50/40' : 'bg-white'">
                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                          :class="!item.read_at ? 'bg-blue-600' : 'bg-transparent'"></span>
                    <div class="min-w-0 flex-1">
                        <button type="button"
                                @click="openNotification(item)"
                                class="w-full text-left cursor-pointer">
                            <p class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></p>
                            <p class="text-xs text-slate-600 mt-0.5 line-clamp-2" x-text="item.message"></p>
                        </button>
                        <div class="flex items-center justify-between gap-2 mt-1.5">
                            <p class="text-[11px] text-slate-400" x-text="item.time_ago"></p>
                            <button type="button"
                                    x-show="!item.read_at"
                                    @click.stop="markOneAsRead(item)"
                                    class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer">
                                Tandai dibaca
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/50">
            <a href="{{ route('dashboard.history') }}"
               class="min-h-[38px] w-full px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs text-center flex items-center justify-center transition">
                Riwayat Transaksi
            </a>
        </div>
    </div>

    <!-- Real-time Toast Notification -->
    <div x-show="toast"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         style="display: none;"
         class="fixed bottom-5 right-5 z-50 max-w-sm w-full bg-white border border-slate-200 rounded-2xl shadow-xl p-4 flex items-start gap-3">
        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
        </div>
        <div class="min-w-0 flex-1 cursor-pointer" @click="openNotification(toast)">
            <p class="text-xs font-bold text-slate-900" x-text="toast?.title"></p>
            <p class="text-xs text-slate-600 mt-0.5 line-clamp-2" x-text="toast?.message"></p>
        </div>
        <button type="button" @click="toast = null" aria-label="Tutup notifikasi" class="text-slate-400 hover:text-slate-600 inline-flex items-center justify-center cursor-pointer"><x-icon name="x" class="w-4 h-4" /></button>
    </div>
</div>
