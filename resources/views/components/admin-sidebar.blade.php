@props(['active' => ''])

@php
    $admin = auth()->user();
    $adminRoleLabel = match ($admin?->role) {
        'admin' => 'Administrator',
        default => ucfirst($admin?->role ?? 'Staff'),
    };
    $adminInitial = strtoupper(mb_substr($admin?->name ?? 'A', 0, 1));

    $pendingKtmCount = \App\Models\User::where('verification_status', 'pending')->count();
    $pendingBoostCount = \App\Models\BoostPayment::where('status', 'pending')->count();
    $pendingAuctionCount = \App\Models\AuctionPayment::where('status', 'pending')->count();
    $pendingListingReportsCount = \App\Models\Report::where('report_type', 'listing')->where('status', 'pending')->count();
    $pendingAccountReportsCount = \App\Models\Report::where('report_type', 'account')->where('status', 'pending')->count();
@endphp

<aside class="hidden lg:flex w-60 shrink-0 flex-col bg-[#1c2541] text-slate-300 border-r border-slate-800/80 sticky top-0 h-screen no-print print:hidden select-none">
    <!-- Brand -->
    <div class="px-5 py-4 border-b border-white/5">
        <a href="{{ route('admin.dashboard') }}" class="block">
            <div class="text-lg font-extrabold text-white tracking-tight">Lungsur.in</div>
            <div class="text-[9px] font-semibold tracking-widest text-slate-400 uppercase">STAFF OPERATIONS</div>
        </a>
    </div>

    <!-- Navigation -->
    <div class="flex-1 px-3 py-3 space-y-3 overflow-hidden">
        <!-- Section: Portal Moderasi -->
        <div>
            <div class="px-3 pb-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase">PORTAL MODERASI</div>
            <nav class="space-y-0.5 text-xs font-medium">
                <!-- Dashboard -->
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 transition {{ $active === 'dashboard' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 {{ $active === 'dashboard' ? 'text-white' : 'text-slate-400' }}"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6Zm10 0a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2V6ZM4 16a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2Zm10 0a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2v-2Z"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <!-- Verifikasi User -->
                <a href="{{ route('admin.verifications.index') }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 transition {{ $active === 'verifications' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 {{ $active === 'verifications' ? 'text-white' : 'text-slate-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 12.75 11.25 15 15 9.75M12 3l8.25 4.5v5.25c0 4.5-3.75 7.5-8.25 9-4.5-1.5-8.25-4.5-8.25-9V7.5L12 3Z"/>
                        </svg>
                        <span>Verifikasi User</span>
                    </span>
                    @if ($pendingKtmCount > 0)
                        <span class="rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs">{{ $pendingKtmCount }}</span>
                    @endif
                </a>
            </nav>
        </div>

        <!-- Section: Monetisasi -->
        <div>
            <div class="px-3 pb-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase">MONETISASI</div>
            <nav class="space-y-0.5 text-xs font-medium">
                <!-- Boost Iklan -->
                <a href="{{ route('admin.payments.boost') }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 transition {{ $active === 'payments.boost' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 {{ $active === 'payments.boost' ? 'text-white' : 'text-slate-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m13 2-9 12h7l-1 8 10-13h-7l1-7Z"/>
                        </svg>
                        <span>Verifikasi Boost Iklan</span>
                    </span>
                    @if ($pendingBoostCount > 0)
                        <span class="rounded-full bg-amber-500 text-slate-950 font-bold px-1.5 py-0.5 text-[10px]">{{ $pendingBoostCount }}</span>
                    @endif
                </a>

                <!-- Biaya Lelang -->
                <a href="{{ route('admin.payments.auction') }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 transition {{ $active === 'payments.auction' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 {{ $active === 'payments.auction' ? 'text-white' : 'text-slate-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="6" width="18" height="12" rx="2"/>
                            <circle cx="12" cy="12" r="2.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M7 9h.01M17 15h.01"/>
                        </svg>
                        <span>Verifikasi Biaya Lelang</span>
                    </span>
                    @if ($pendingAuctionCount > 0)
                        <span class="rounded-full bg-emerald-500 text-white font-bold px-1.5 py-0.5 text-[10px]">{{ $pendingAuctionCount }}</span>
                    @endif
                </a>
            </nav>
        </div>

        <!-- Section: Sistem & Aduan -->
        <div>
            <div class="px-3 pb-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase">SISTEM & ADUAN</div>
            <nav class="space-y-0.5 text-xs font-medium">
                <!-- Laporan Iklan -->
                <a href="{{ route('admin.reports.index') }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 transition {{ $active === 'reports' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 {{ $active === 'reports' ? 'text-white' : 'text-slate-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M7.5 3.75h6l4.5 4.5v12H7.5a2.25 2.25 0 0 1-2.25-2.25V6A2.25 2.25 0 0 1 7.5 3.75Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M13.5 3.75v4.5H18M9 12h6M9 15.75h6"/>
                        </svg>
                        <span>Laporan Iklan</span>
                    </span>
                    @if ($pendingListingReportsCount > 0)
                        <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-slate-900 shadow-xs">{{ $pendingListingReportsCount }}</span>
                    @endif
                </a>

                <!-- Laporan Akun -->
                <a href="{{ route('admin.account_reports.index') }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 transition {{ $active === 'account_reports' ? 'bg-blue-600 font-semibold text-white shadow-xs' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 {{ $active === 'account_reports' ? 'text-white' : 'text-slate-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15 19.5a6 6 0 0 0-12 0m12 0h6m-6 0a6 6 0 0 0-1.2-3.6M9 13.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M18 8.25v4.5m-2.25-2.25h4.5"/>
                        </svg>
                        <span>Laporan Akun</span>
                    </span>
                    @if ($pendingAccountReportsCount > 0)
                        <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs">{{ $pendingAccountReportsCount }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </div>

    <!-- Bottom User Profile Card (Ringkas & Proporsional) -->
    <div class="mt-auto p-3 border-t border-white/5">
        <div class="rounded-xl bg-white/5 p-2.5 text-xs">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600 font-bold text-white text-xs shadow-xs">
                    {{ $adminInitial }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="truncate font-bold text-white text-xs">{{ $admin?->name ?? 'Admin Lungsur.in' }}</div>
                    <div class="truncate text-[10px] text-slate-400">{{ $admin?->email ?? 'admin@lungsurin.test' }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            title="Keluar"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer"
                            aria-label="Keluar">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        <div class="mt-1.5 text-center text-[9px] text-slate-500">© 2026 Lungsur Campus</div>
    </div>
</aside>
