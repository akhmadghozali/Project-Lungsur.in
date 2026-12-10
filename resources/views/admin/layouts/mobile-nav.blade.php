@php
    $mobilePendingKtm = \App\Models\User::where('verification_status', 'pending')->count();
    $mobilePendingBoost = \App\Models\BoostPayment::where('status', 'pending')->count();
    $mobilePendingAuction = \App\Models\AuctionPayment::where('status', 'pending')->count();
    $mobilePendingListingReports = \App\Models\Report::where('report_type', 'listing')->where('status', 'pending')->count();
    $mobilePendingAccountReports = \App\Models\Report::where('report_type', 'account')->where('status', 'pending')->count();
@endphp

<nav aria-label="Menu Admin Mobile" class="no-print lg:hidden bg-[#1c2541] px-3 py-2.5 flex items-center gap-2 overflow-x-auto no-scrollbar border-b border-slate-800">
    <a href="{{ route('admin.dashboard') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="chart" class="w-4 h-4" />
        <span>Dashboard</span>
    </a>
    <a href="{{ route('admin.verifications.index') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.verifications.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="shield" class="w-4 h-4" />
        <span>Verifikasi KTM</span>
        @if ($mobilePendingKtm > 0)
            <span class="rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $mobilePendingKtm }}</span>
        @endif
    </a>
    <a href="{{ route('admin.payments.boost') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.payments.boost', 'admin.payments.boost.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="bolt" class="w-4 h-4" />
        <span>Boost Iklan</span>
        @if ($mobilePendingBoost > 0)
            <span class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-extrabold text-slate-950">{{ $mobilePendingBoost }}</span>
        @endif
    </a>
    <a href="{{ route('admin.payments.auction') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.payments.auction', 'admin.payments.auction.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="gavel" class="w-4 h-4" />
        <span>Biaya Lelang</span>
        @if ($mobilePendingAuction > 0)
            <span class="rounded-full bg-emerald-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $mobilePendingAuction }}</span>
        @endif
    </a>
    <a href="{{ route('admin.reports.index') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.reports.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="flag" class="w-4 h-4" />
        <span>Laporan Iklan</span>
        @if ($mobilePendingListingReports > 0)
            <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $mobilePendingListingReports }}</span>
        @endif
    </a>
    <a href="{{ route('admin.account_reports.index') }}"
       class="min-h-[44px] shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('admin.account_reports.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-200 bg-white/10 hover:bg-white/15' }}">
        <x-icon name="user" class="w-4 h-4" />
        <span>Laporan Akun</span>
        @if ($mobilePendingAccountReports > 0)
            <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $mobilePendingAccountReports }}</span>
        @endif
    </a>
</nav>
