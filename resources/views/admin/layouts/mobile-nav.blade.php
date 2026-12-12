@php
    $mobileAdmin = auth()->user();
    $mobileAdminName = $mobileAdmin?->name ?? 'Admin';
    $mobileAdminInitial = strtoupper(mb_substr($mobileAdminName, 0, 1));
    $mobileAdminRole = match ($mobileAdmin?->role ?? 'admin') {
        'admin' => 'Administrator',
        default => ucfirst((string) $mobileAdmin?->role),
    };

    $mobilePendingKtm = \App\Models\User::where('verification_status', 'pending')->count();
    $mobilePendingBoost = \App\Models\BoostPayment::where('status', 'pending')->count();
    $mobilePendingAuction = \App\Models\AuctionPayment::where('status', 'pending')->count();
    $mobilePendingListingReports = \App\Models\Report::where('report_type', 'listing')->where('status', 'pending')->count();
    $mobilePendingAccountReports = \App\Models\Report::where('report_type', 'account')->where('status', 'pending')->count();
    $mobileTotalPending = $mobilePendingKtm + $mobilePendingBoost + $mobilePendingAuction + $mobilePendingListingReports + $mobilePendingAccountReports;

    $mobileCurrentPage = match (true) {
        request()->routeIs('admin.dashboard') => 'Dashboard',
        request()->routeIs('admin.verifications.*') => 'Verifikasi KTM',
        request()->routeIs('admin.payments.boost', 'admin.payments.boost.*') => 'Boost Iklan',
        request()->routeIs('admin.payments.auction', 'admin.payments.auction.*') => 'Biaya Lelang',
        request()->routeIs('admin.reports.*') => 'Laporan Iklan',
        request()->routeIs('admin.account_reports.*') => 'Laporan Akun',
        default => 'Panel Admin',
    };
@endphp

<style>[x-cloak] { display: none !important; }</style>

<div x-data="{ adminMobileOpen: false }"
     @keydown.escape.window="adminMobileOpen = false"
     class="no-print lg:hidden sticky top-0 z-40">

    {{-- Topbar Mobile Admin --}}
    <div class="flex h-16 items-center justify-between gap-3 bg-[#1c2541] px-4 text-white border-b border-white/10 shadow-sm">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm font-black text-white shadow-xs">
                L
            </span>
            <div class="min-w-0 leading-tight">
                <div class="text-base font-extrabold tracking-tight text-white">
                    Lungsur<span class="text-blue-400">.in</span>
                </div>
                <div class="truncate text-[11px] font-semibold text-slate-300">
                    {{ $mobileCurrentPage }}
                </div>
            </div>
        </a>

        <button type="button"
                @click="adminMobileOpen = !adminMobileOpen"
                :aria-expanded="adminMobileOpen.toString()"
                aria-label="Menu Admin Mobile"
                class="relative inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-bold text-white hover:bg-white/15 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
            <svg x-show="!adminMobileOpen" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg x-show="adminMobileOpen" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <span>Menu</span>
            @if ($mobileTotalPending > 0)
                <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white">
                    {{ $mobileTotalPending > 99 ? '99+' : $mobileTotalPending }}
                </span>
            @endif
        </button>
    </div>

    {{-- Backdrop --}}
    <div x-show="adminMobileOpen"
         x-cloak
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="adminMobileOpen = false"
         class="fixed inset-0 top-16 z-30 bg-slate-950/50 backdrop-blur-[1px]"></div>

    {{-- Drawer Navigasi Mobile Admin --}}
    <nav x-show="adminMobileOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         aria-label="Menu Admin Mobile"
         class="fixed inset-x-0 top-16 z-40 max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain bg-[#1c2541] px-4 pt-4 pb-[calc(2rem+env(safe-area-inset-bottom))] text-slate-200 shadow-2xl border-b border-white/10 space-y-5">

        {{-- Ringkasan --}}
        <div class="space-y-1">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Ringkasan</p>
            <a href="{{ route('admin.dashboard') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="chart" class="w-4 h-4 shrink-0" />
                    <span>Dashboard</span>
                </span>
            </a>
        </div>

        {{-- Antrean & Monetisasi --}}
        <div class="space-y-1 border-t border-white/10 pt-4">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Verifikasi &amp; Monetisasi</p>

            <a href="{{ route('admin.verifications.index') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.verifications.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="shield" class="w-4 h-4 shrink-0" />
                    <span>Verifikasi KTM</span>
                </span>
                @if ($mobilePendingKtm > 0)
                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $mobilePendingKtm }}</span>
                @endif
            </a>

            <a href="{{ route('admin.payments.boost') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.payments.boost', 'admin.payments.boost.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="bolt" class="w-4 h-4 shrink-0" />
                    <span>Boost Iklan</span>
                </span>
                @if ($mobilePendingBoost > 0)
                    <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-slate-950">{{ $mobilePendingBoost }}</span>
                @endif
            </a>

            <a href="{{ route('admin.payments.auction') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.payments.auction', 'admin.payments.auction.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="gavel" class="w-4 h-4 shrink-0" />
                    <span>Biaya Lelang</span>
                </span>
                @if ($mobilePendingAuction > 0)
                    <span class="rounded-full bg-emerald-500 px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $mobilePendingAuction }}</span>
                @endif
            </a>
        </div>

        {{-- Moderasi Laporan --}}
        <div class="space-y-1 border-t border-white/10 pt-4">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Moderasi Laporan</p>

            <a href="{{ route('admin.reports.index') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.reports.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="flag" class="w-4 h-4 shrink-0" />
                    <span>Laporan Iklan</span>
                </span>
                @if ($mobilePendingListingReports > 0)
                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $mobilePendingListingReports }}</span>
                @endif
            </a>

            <a href="{{ route('admin.account_reports.index') }}"
               @click="adminMobileOpen = false"
               class="min-h-[44px] flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('admin.account_reports.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 hover:bg-white/10' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="user" class="w-4 h-4 shrink-0" />
                    <span>Laporan Akun</span>
                </span>
                @if ($mobilePendingAccountReports > 0)
                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $mobilePendingAccountReports }}</span>
                @endif
            </a>
        </div>

        {{-- Profil & Keluar --}}
        <div class="border-t border-white/10 pt-4 space-y-3">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3.5 py-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">
                    {{ $mobileAdminInitial }}
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="truncate text-sm font-bold text-white">{{ $mobileAdminName }}</div>
                    <div class="text-[11px] font-medium text-slate-300">{{ $mobileAdminRole }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="min-h-[44px] w-full flex items-center justify-center gap-2 rounded-xl border border-rose-400/30 bg-rose-500/15 px-4 py-2.5 text-sm font-bold text-rose-200 hover:bg-rose-500/25 transition cursor-pointer">
                    <span>Keluar Panel Admin</span>
                </button>
            </form>
        </div>
    </nav>
</div>
