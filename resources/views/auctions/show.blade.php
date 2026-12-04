<x-layouts.app>
    <x-slot:title>
        {{ $auction->listing?->title ?? 'Detail Lelang' }} - Lungsur.in
    </x-slot:title>

    @php
        $listing = $auction->listing;
        $highestBid = $auction->highestBid;

        $isPendingVerification = in_array($auction->status, ['pending_payment', 'pending_approval'], true);
        $isExpired = $auction->isExpired();
        $isClosed = $isPendingVerification || $auction->status !== 'active' || $isExpired || ! $auction->end_time;

        $isNotStarted = $auction->status === 'active'
            && $auction->start_time
            && now()->lt($auction->start_time);

        $canBid = ! $isPendingVerification && ! $isClosed && ! $isNotStarted;

        $remaining = $canBid
            ? $auction->timeRemainingSeconds()
            : 0;

        $currentPrice = $auction->currentPrice();
        $minimumBid = $auction->minNextBid();

        $isOwner = auth()->check()
            && $listing
            && (int) auth()->id() === (int) $listing->user_id;

        $isAdmin = auth()->check()
            && auth()->user()->role === 'admin';

        $isVerified = auth()->check()
            && auth()->user()->verification_status === 'active';

        $canContactSeller = $isClosed
            && auth()->check()
            && $auction->winner_id !== null
            && (int) $auction->winner_id === (int) auth()->id();

        $isHighestBidder = auth()->check()
            && $highestBid
            && (int) $highestBid->user_id === (int) auth()->id();

        $isSeller = auth()->check()
            && auth()->user()->isSeller();

        $showBidModal = $canBid
            && auth()->check()
            && $isVerified
            && ! $isAdmin
            && ! $isOwner
            && ! $isSeller
            && ! $isHighestBidder;

        $bidCap = (float) $auction->bid_cap;
        $inc = (int) ($auction->bid_increment ?: 10000);
        $quickPreset1 = $minimumBid;
        $quickPreset2 = $bidCap > 0 ? min($minimumBid + $inc, (int) $bidCap) : ($minimumBid + $inc);
        $quickPreset3 = $bidCap > 0 ? (int) $bidCap : ($minimumBid + ($inc * 2));

        $galleryUrls = $listing
            ? $listing->images
                ->sortByDesc('is_primary')
                ->values()
                ->map(function ($img) {
                    $u = $img->image_url;
                    return \Illuminate\Support\Str::startsWith($u, ['http://', 'https://'])
                        ? $u
                        : asset('storage/' . ltrim($u, '/'));
                })
                ->values()
                ->all()
            : [];
        $conditionLabel = $listing?->condition_checklist['kondisi'] ?? null;
    @endphp

    <div
        id="auction-detail"
        class="space-y-5 sm:space-y-6 pb-20 sm:pb-0"
        data-auction-active="{{ $canBid ? 'true' : 'false' }}"
        data-auction-status="{{ $auction->status }}"
        data-remaining-seconds="{{ $remaining }}"
        data-expire-url="{{ route('auctions.expire', $auction->id) }}"
        data-status-url="{{ route('auctions.status', $auction->id) }}"
        data-chat-url="{{ route('chat.index', ['listing_id' => $auction->listing_id]) }}"
        data-bid-increment="{{ $inc }}"
        data-bid-cap="{{ (int) $bidCap }}"
        data-current-user-id="{{ auth()->id() ?? '' }}"
        data-is-owner="{{ $isOwner ? 'true' : 'false' }}"
        data-is-admin="{{ $isAdmin ? 'true' : 'false' }}"
        data-is-verified="{{ $isVerified ? 'true' : 'false' }}"
        data-is-seller="{{ $isSeller ? 'true' : 'false' }}"
        data-switch-mode-url="{{ route('user.switch_mode') }}"
    >
        <a
            href="{{ route('auctions.index') }}"
            class="min-h-[44px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm font-bold text-slate-700 shadow-2xs transition hover:border-blue-300 hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Daftar Lelang</span>
        </a>

        <div
            id="bid-feedback"
            class="hidden rounded-xl border px-4 py-3 text-sm font-semibold"
            role="alert"
            aria-live="polite"
        ></div>

        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-5 sm:gap-6 lg:grid-cols-5">

            <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs lg:col-span-3"
                     x-data="{
                         photos: {{ \Illuminate\Support\Js::from($galleryUrls) }},
                         activeIdx: 0,
                         zoomOpen: false,
                         prev() {
                             if (this.photos.length <= 1) return;
                             this.activeIdx = (this.activeIdx - 1 + this.photos.length) % this.photos.length;
                         },
                         next() {
                             if (this.photos.length <= 1) return;
                             this.activeIdx = (this.activeIdx + 1) % this.photos.length;
                         }
                     }"
                     @keydown.escape.window="zoomOpen = false">
                <div class="relative h-64 overflow-hidden bg-slate-100 sm:h-80 lg:h-96">
                    <template x-if="photos.length > 0">
                        <img
                            :src="photos[activeIdx]"
                            alt="{{ $listing?->title ?? 'Foto barang lelang' }}"
                            @click="zoomOpen = true"
                            class="h-full w-full object-contain bg-slate-100 cursor-zoom-in transition duration-200"
                        >
                    </template>
                    <template x-if="photos.length === 0">
                        <div class="flex h-full w-full items-center justify-center text-sm font-medium text-slate-500">
                            Belum ada foto barang
                        </div>
                    </template>

                    <span
                        id="auction-status-badge"
                        class="absolute left-4 top-4 rounded-full px-3.5 py-1.5 text-xs font-bold shadow-2xs {{ $isPendingVerification ? 'bg-amber-50 text-amber-800 border border-amber-200' : ($isClosed ? 'bg-slate-800/95 text-white' : ($isNotStarted ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200')) }}"
                    >
                        {{ $isPendingVerification ? 'Menunggu Verifikasi Admin' : ($isClosed ? 'Lelang Ditutup' : ($isNotStarted ? 'Belum Dimulai' : 'Sedang Berlangsung')) }}
                    </span>

                    <template x-if="photos.length > 0">
                        <div class="absolute right-4 top-4 flex items-center gap-2">
                            <span x-show="photos.length > 1"
                                  class="rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-bold text-white tabular-nums"
                                  x-text="(activeIdx + 1) + ' / ' + photos.length"></span>
                            <button type="button"
                                    @click="zoomOpen = true"
                                    aria-label="Perbesar foto barang"
                                    class="w-11 h-11 rounded-full bg-white/95 border border-slate-200 text-slate-700 hover:text-blue-600 shadow-xs flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16zm0-11v6m-3-3h6"/>
                                </svg>
                            </button>
                        </div>
                    </template>

                    <template x-if="photos.length > 1">
                        <div>
                            <button type="button"
                                    @click="prev()"
                                    aria-label="Foto sebelumnya"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white border border-slate-200 text-slate-800 shadow-sm flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                            <button type="button"
                                    @click="next()"
                                    aria-label="Foto berikutnya"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white border border-slate-200 text-slate-800 shadow-sm flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>

                <template x-if="photos.length > 1">
                    <div class="flex items-center gap-2.5 overflow-x-auto px-4 py-3 bg-slate-50/70 border-t border-slate-100">
                        <template x-for="(photoUrl, idx) in photos" :key="idx">
                            <button type="button"
                                    @click="activeIdx = idx"
                                    :aria-label="'Lihat foto ke-' + (idx + 1)"
                                    :class="activeIdx === idx ? 'ring-2 ring-blue-600 border-blue-600 opacity-100' : 'border-slate-200 opacity-75 hover:opacity-100'"
                                    class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-white transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <img :src="photoUrl" alt="Thumbnail foto barang" class="h-full w-full object-cover">
                            </button>
                        </template>
                    </div>
                </template>

                <div x-show="zoomOpen"
                     x-cloak
                     role="dialog"
                     aria-modal="true"
                     aria-label="Pratinjau foto barang"
                     @click.self="zoomOpen = false"
                     class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/90 p-4 backdrop-blur-xs">
                    <button type="button"
                            @click="zoomOpen = false"
                            aria-label="Tutup pratinjau foto"
                            class="absolute right-4 top-4 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                    <img :src="photos[activeIdx]" alt="{{ $listing?->title ?? 'Foto diperbesar' }}" class="max-h-[86dvh] max-w-full rounded-2xl object-contain shadow-2xl">
                </div>

                <div class="space-y-4 p-5 sm:p-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-blue-50 border border-blue-100 px-2.5 py-1 text-xs font-bold text-blue-700">
                            {{ $listing?->category?->name ?? 'Perlengkapan Kos' }}
                        </span>

                        @if ($conditionLabel)
                            <span class="rounded-lg bg-emerald-50 border border-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">
                                Kondisi: {{ $conditionLabel }}
                            </span>
                        @endif

                        <span class="text-xs font-medium text-slate-600">
                            Dipublikasikan {{ $auction->created_at?->format('d M Y') }}
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-3xl font-black tracking-tight text-slate-900">
                        {{ $listing?->title ?? 'Barang lelang' }}
                    </h1>

                    @auth
                        @if ($listing?->user)
                            <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                                    {{ strtoupper(substr($listing->user->name, 0, 1)) }}
                                </div>

                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-600">
                                        Penjual Mahasiswa
                                    </p>

                                    <p class="truncate text-sm font-bold text-slate-900">
                                        {{ $listing->user->name }}
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endauth

                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Deskripsi Barang
                        </h2>

                        <p class="mt-2 whitespace-pre-line text-xs sm:text-sm leading-relaxed text-slate-700">
                            {{ $listing?->description ?: 'Penjual belum menambahkan deskripsi barang.' }}
                        </p>
                    </div>

                    @if ($listing?->addresses)
                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-xs font-semibold text-slate-600">
                                Area Kampus / Lokasi Barang
                            </p>

                            <p class="mt-1 text-sm font-bold text-slate-900">
                                {{ $listing->addresses }}
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            <aside class="space-y-5 lg:col-span-2">

                <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                    <p class="text-xs sm:text-sm font-semibold text-slate-600">
                        Harga tertinggi saat ini
                    </p>

                    <p
                        id="current-price"
                        class="mt-1 text-2xl sm:text-3xl font-black tracking-tight text-blue-700"
                    >
                        Rp {{ number_format($currentPrice, 0, ',', '.') }}
                    </p>

                    <p class="mt-1.5 text-xs font-medium text-slate-600">
                        Harga awal: Rp {{ number_format($auction->starting_price, 0, ',', '.') }}
                        @if ($bidCap > 0)
                            • Batas Menang Instan: <strong class="text-slate-900">Rp {{ number_format($bidCap, 0, ',', '.') }}</strong>
                        @endif
                    </p>

                    <div class="mt-4 sm:mt-5 rounded-2xl bg-slate-50 border border-slate-100 p-4">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <span class="text-xs sm:text-sm font-bold text-slate-800">
                                Sisa waktu lelang
                            </span>

                            <span class="text-[11px] font-semibold text-slate-600">
                                Waktu server
                            </span>
                        </div>

                        <div
                            id="auction-countdown"
                            class="grid grid-cols-4 gap-2 text-center"
                        >
                            @foreach ([
                                ['days', 'Hari'],
                                ['hours', 'Jam'],
                                ['minutes', 'Menit'],
                                ['seconds', 'Detik'],
                            ] as [$unit, $label])
                                <div class="rounded-xl border border-slate-200/80 bg-white px-1 py-2.5 sm:py-3">
                                    <span
                                        data-unit="{{ $unit }}"
                                        class="block text-lg sm:text-xl font-black tabular-nums text-slate-900"
                                    >00</span>

                                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-600">
                                        {{ $label }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <p
                            id="closed-message"
                            class="mt-3 hidden text-center text-sm font-bold text-rose-600"
                        >
                            Lelang Ditutup
                        </p>

                        <p
                            id="not-started-message"
                            class="mt-3 {{ $isNotStarted ? '' : 'hidden' }} text-center text-sm font-bold text-amber-800"
                        >
                            Lelang belum dimulai.
                        </p>
                    </div>

                    <div class="mt-4 sm:mt-5 grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-3">
                            <p class="font-medium text-slate-600">
                                Kelipatan tawaran
                            </p>

                            <p class="mt-1 font-bold text-slate-900">
                                Rp {{ number_format($auction->bid_increment, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-3">
                            <p class="font-medium text-slate-600">
                                Jumlah penawaran
                            </p>

                            <p id="bid-count" class="mt-1 font-bold text-slate-900">
                                {{ $auction->bids->count() }} penawaran
                            </p>
                        </div>
                    </div>

                    <div id="bid-action-area" class="mt-5">

                        @if ($isClosed)
                            <div class="space-y-3">
                                <div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-center text-sm font-bold text-slate-700">
                                    Lelang Ditutup
                                </div>

                                @if ($canContactSeller)
                                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-center text-xs font-semibold text-emerald-800">
                                        Selamat! Kamu adalah pemenang lelang ini. Hubungi penjual melalui Ruang Obrolan untuk koordinasi transaksi.
                                    </div>
                                    <a
                                        href="{{ route('chat.index', ['listing_id' => $auction->listing_id]) }}"
                                        id="contact-seller-button"
                                        class="min-h-[48px] flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white transition hover:bg-blue-700 shadow-md shadow-blue-500/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                        <span>Hubungi Penjual &rarr;</span>
                                    </a>
                                @endif
                            </div>

                        @elseif ($isNotStarted)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-center text-sm font-semibold text-amber-800">
                                Lelang belum dimulai.
                            </div>

                        @elseif (auth()->guest())
                            <div class="space-y-3">
                                <p class="text-center text-xs sm:text-sm text-slate-600">
                                    Masuk atau daftar akun mahasiswa untuk ikut menawar.
                                </p>

                                <a
                                    href="{{ route('login') }}"
                                    class="min-h-[48px] flex w-full items-center justify-center rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    Masuk untuk Menawar
                                </a>

                                <a
                                    href="{{ route('register') }}"
                                    class="min-h-[44px] flex items-center justify-center text-center text-xs sm:text-sm font-bold text-blue-600 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 rounded-xl"
                                >
                                    Belum punya akun? Daftar sekarang
                                </a>
                            </div>

                        @elseif ($isAdmin)
                            <div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700">
                                Administrator tidak dapat ikut menawar.
                            </div>

                        @elseif (! $isVerified)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-center text-sm font-semibold text-amber-800">
                                Akun harus terverifikasi aktif untuk ikut menawar.
                            </div>

                        @elseif ($isOwner)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-center text-sm font-semibold text-amber-800">
                                Kamu tidak dapat menawar barang lelang milik sendiri.
                            </div>

                        @elseif ($isHighestBidder)
                            <div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-800">
                                Kamu sedang menjadi penawar tertinggi. Tunggu penawaran peserta lain.
                            </div>

                        @elseif ($isSeller)
                            <div class="rounded-2xl border border-amber-200 bg-amber-50/90 p-4 text-center space-y-2.5">
                                <p class="text-xs font-semibold text-amber-900 leading-relaxed">
                                    Kamu sedang dalam <span class="font-bold">Mode Penjual</span>. Beralih ke <span class="font-bold">Mode Pembeli</span> untuk mengajukan penawaran lelang ini.
                                </p>
                                <form method="POST" action="{{ route('user.switch_mode') }}">
                                    @csrf
                                    <input type="hidden" name="mode" value="buyer">
                                    <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-bold text-xs shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                                        Beralih ke Mode Pembeli &amp; Tawar
                                    </button>
                                </form>
                            </div>

                        @else
                            <button
                                id="open-bid-modal"
                                type="button"
                                class="w-full min-h-[48px] rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white shadow-md shadow-blue-500/20 transition hover:bg-blue-700 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                            >
                                Tawar Sekarang
                            </button>
                        @endif
                    </div>

                    <p class="mt-3 text-center text-[11px] leading-relaxed text-slate-600">
                        Setelah lelang ditutup, hanya pemenang lelang yang dapat menghubungi penjual melalui Ruang Obrolan.
                    </p>
                </section>

                <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-black text-slate-900">
                                Leaderboard Penawaran
                            </h2>
                            <p class="text-[11px] font-medium text-slate-600 mt-0.5">
                                Diperbarui otomatis setiap beberapa detik
                            </p>
                        </div>

                        <span id="bid-history-count" class="rounded-lg bg-blue-50 border border-blue-100 px-2.5 py-1 text-xs font-bold text-blue-700 tabular-nums">
                            {{ $auction->bids->count() }} penawaran
                        </span>
                    </div>

                    <div id="bid-history" class="mt-4 space-y-2.5">
                        @forelse ($auction->bids as $rankIndex => $bid)
                            @php $isLeaderRow = $rankIndex === 0; @endphp
                            <div class="bid-history-item flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 border {{ $isLeaderRow ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-100 bg-slate-50/40' }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-7 h-7 rounded-lg text-xs font-black flex items-center justify-center shrink-0 {{ $isLeaderRow ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-700' }}">
                                        #{{ $rankIndex + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <p class="truncate text-sm font-bold text-slate-900">
                                                {{ $bid->user?->name ?? 'Mahasiswa' }}
                                            </p>
                                            @if ($isLeaderRow)
                                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800 shrink-0">
                                                    {{ $isClosed ? 'Pemenang' : 'Memimpin' }}
                                                </span>
                                            @endif
                                        </div>

                                        <p class="mt-0.5 text-[11px] font-medium text-slate-600">
                                            {{ $bid->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </p>
                                    </div>
                                </div>

                                <p class="shrink-0 text-sm font-black {{ $isLeaderRow ? 'text-emerald-800' : 'text-blue-700' }} tabular-nums">
                                    Rp {{ number_format($bid->bid_amount, 0, ',', '.') }}
                                </p>
                            </div>
                        @empty
                            <p
                                id="no-bids-message"
                                class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-5 text-center text-xs sm:text-sm font-medium text-slate-600"
                            >
                                Belum ada penawaran. Jadilah penawar pertama!
                            </p>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>

    <div id="mobile-auction-sticky-bar" class="sm:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 px-4 py-2.5 shadow-[0_-4px_16px_rgba(15,23,42,0.06)]">
        <div class="flex items-center justify-between gap-3 max-w-xl mx-auto">
            <div class="min-w-0">
                <span class="block text-[11px] font-semibold text-slate-600">Harga tertinggi</span>
                <span id="mobile-sticky-price" class="block text-base font-black text-blue-700">Rp {{ number_format($currentPrice, 0, ',', '.') }}</span>
            </div>

            <div id="mobile-sticky-action">
                @if ($showBidModal)
                    <button type="button"
                            id="open-bid-modal-mobile"
                            class="shrink-0 min-h-[44px] px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs inline-flex items-center justify-center shadow-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        Tawar Sekarang
                    </button>
                @elseif ($canContactSeller)
                    <a href="{{ route('chat.index', ['listing_id' => $auction->listing_id]) }}"
                       class="shrink-0 min-h-[44px] px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs inline-flex items-center justify-center shadow-sm transition">
                        Hubungi Penjual
                    </a>
                @elseif ($canBid && auth()->guest())
                    <a href="{{ route('login') }}"
                       class="shrink-0 min-h-[44px] px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs inline-flex items-center justify-center shadow-sm transition">
                        Masuk &amp; Tawar
                    </a>
                @elseif ($canBid && $isSeller)
                    <form method="POST" action="{{ route('user.switch_mode') }}">
                        @csrf
                        <input type="hidden" name="mode" value="buyer">
                        <button type="submit" class="shrink-0 min-h-[44px] px-3.5 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                            Mode Pembeli
                        </button>
                    </form>
                @elseif ($isHighestBidder && !$isClosed)
                    <span class="shrink-0 px-3 py-2 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-bold text-xs">
                        Penawar Tertinggi
                    </span>
                @elseif ($isClosed)
                    <span class="shrink-0 px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs">
                        Lelang Ditutup
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if ($showBidModal)
        <div
            id="bid-modal"
            class="fixed inset-0 z-[60] hidden items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="bid-modal-title"
        >
            <div class="my-auto w-full max-w-md rounded-3xl bg-white p-5 shadow-2xl sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-700">
                            Penawaran Lelang
                        </p>

                        <h2 id="bid-modal-title" class="mt-1 text-xl font-black text-slate-900">
                            Ajukan Harga Tawaran
                        </h2>

                        <p class="mt-1 text-xs sm:text-sm text-slate-600">
                            Pilih nominal cepat atau ketik tawaran sesuai kelipatan lelang.
                        </p>
                    </div>

                    <button
                        type="button"
                        id="close-bid-modal"
                        class="w-11 h-11 shrink-0 rounded-xl flex items-center justify-center text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                        aria-label="Tutup modal penawaran"
                    >
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="mt-4 rounded-2xl bg-blue-50 border border-blue-100 p-4">
                    <p class="text-xs font-semibold text-blue-800">
                        Penawaran minimum berikutnya
                    </p>

                    <p id="minimum-bid-label" class="mt-1 text-lg font-black text-blue-900">
                        Rp {{ number_format($minimumBid, 0, ',', '.') }}
                    </p>
                </div>

                <form
                    id="bid-form"
                    action="{{ route('auctions.bids.store', $auction->id) }}"
                    method="POST"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">
                            Pilih Cepat Nominal
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button"
                                    data-quick-bid="{{ $quickPreset1 }}"
                                    class="js-quick-bid min-h-[44px] px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 text-slate-800 hover:text-blue-700 text-xs font-bold transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <span class="block text-[10px] text-slate-600 font-semibold">Minimum</span>
                                <span class="js-quick-bid-label">Rp {{ number_format($quickPreset1, 0, ',', '.') }}</span>
                            </button>
                            <button type="button"
                                    data-quick-bid="{{ $quickPreset2 }}"
                                    class="js-quick-bid min-h-[44px] px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 text-slate-800 hover:text-blue-700 text-xs font-bold transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <span class="block text-[10px] text-slate-600 font-semibold">+1 Kelipatan</span>
                                <span class="js-quick-bid-label">Rp {{ number_format($quickPreset2, 0, ',', '.') }}</span>
                            </button>
                            <button type="button"
                                    data-quick-bid="{{ $quickPreset3 }}"
                                    class="js-quick-bid min-h-[44px] px-2 py-2 rounded-xl border border-blue-200 bg-blue-50/60 hover:bg-blue-100 text-blue-800 text-xs font-bold transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <span class="block text-[10px] text-blue-700 font-semibold">{{ $bidCap > 0 ? 'Menang Instan' : '+2 Kelipatan' }}</span>
                                <span class="js-quick-bid-label">Rp {{ number_format($quickPreset3, 0, ',', '.') }}</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="bid_amount" class="block text-xs sm:text-sm font-bold text-slate-800">
                            Nominal tawaran (Rp)
                        </label>

                        <input
                            id="bid_amount"
                            name="bid_amount"
                            type="number"
                            inputmode="numeric"
                            min="{{ $minimumBid }}"
                            step="1000"
                            @if ($bidCap > 0)
                                max="{{ $bidCap }}"
                            @endif
                            value="{{ $minimumBid }}"
                            required
                            class="mt-1.5 w-full min-h-[46px] rounded-xl border border-slate-300 px-4 py-3 text-base font-bold text-slate-900 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-100"
                        >
                    </div>

                    <div class="space-y-1 text-xs leading-relaxed text-slate-600">
                        <p>
                            Kelipatan tawaran: <strong class="text-slate-800">Rp {{ number_format($auction->bid_increment, 0, ',', '.') }}</strong>.
                        </p>

                        @if ($bidCap > 0)
                            <p>
                                Batas maksimal / menang instan (buy-out): <strong class="text-slate-800">Rp {{ number_format($bidCap, 0, ',', '.') }}</strong>.
                            </p>
                        @endif
                    </div>

                    <p
                        id="bid-form-error"
                        class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3 py-2.5 text-xs sm:text-sm font-semibold text-rose-800"
                        role="alert"
                    ></p>

                    <div class="flex gap-3 pt-1">
                        <button
                            type="button"
                            id="cancel-bid-modal"
                            class="flex-1 min-h-[46px] rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            id="submit-bid-button"
                            class="flex-1 min-h-[46px] rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                        >
                            Kirim Penawaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.getElementById('auction-detail');

            if (!root) return;

            let remainingSeconds = Math.max(
                0,
                Number(root.dataset.remainingSeconds || 0)
            );

            let timerStartedAt = performance.now();
            let timerInterval = null;
            let leaderboardInterval = null;
            let expirationRequestSent = false;

            const currentUserId = root.dataset.currentUserId ? Number(root.dataset.currentUserId) : null;
            const statusUrl = root.dataset.statusUrl;
            const chatUrl = root.dataset.chatUrl;
            const bidIncrement = Math.max(1000, Number(root.dataset.bidIncrement || 10000));
            const bidCap = Math.max(0, Number(root.dataset.bidCap || 0));
            const isOwner = root.dataset.isOwner === 'true';
            const isAdmin = root.dataset.isAdmin === 'true';
            const isVerified = root.dataset.isVerified === 'true';
            const isSeller = root.dataset.isSeller === 'true';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const modal = document.getElementById('bid-modal');
            const openButton = document.getElementById('open-bid-modal');
            const openButtonMobile = document.getElementById('open-bid-modal-mobile');
            const form = document.getElementById('bid-form');
            const input = document.getElementById('bid_amount');
            const submitButton = document.getElementById('submit-bid-button');
            const errorBox = document.getElementById('bid-form-error');
            const feedback = document.getElementById('bid-feedback');

            const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

            const renderLeaderboard = (bids, isClosedState) => {
                const history = document.getElementById('bid-history');
                if (!history) return;

                const total = Array.isArray(bids) ? bids.length : 0;
                const countEl = document.getElementById('bid-count');
                const headerCountEl = document.getElementById('bid-history-count');
                if (countEl) countEl.textContent = total + ' penawaran';
                if (headerCountEl) headerCountEl.textContent = total + ' penawaran';

                history.innerHTML = '';

                if (total === 0) {
                    const empty = document.createElement('p');
                    empty.id = 'no-bids-message';
                    empty.className = 'rounded-xl bg-slate-50 border border-slate-100 px-3 py-5 text-center text-xs sm:text-sm font-medium text-slate-600';
                    empty.textContent = 'Belum ada penawaran. Jadilah penawar pertama!';
                    history.appendChild(empty);
                    return;
                }

                bids.forEach((bid, index) => {
                    const isLeader = index === 0;
                    const row = document.createElement('div');
                    row.className = 'bid-history-item flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 border ' + (isLeader ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-100 bg-slate-50/40');

                    const leftWrap = document.createElement('div');
                    leftWrap.className = 'flex items-center gap-2.5 min-w-0';

                    const rankBadge = document.createElement('span');
                    rankBadge.className = 'w-7 h-7 rounded-lg text-xs font-black flex items-center justify-center shrink-0 ' + (isLeader ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-700');
                    rankBadge.textContent = '#' + (index + 1);

                    const info = document.createElement('div');
                    info.className = 'min-w-0';

                    const nameRow = document.createElement('div');
                    nameRow.className = 'flex items-center gap-1.5';

                    const nameEl = document.createElement('p');
                    nameEl.className = 'truncate text-sm font-bold text-slate-900';
                    nameEl.textContent = bid.bidder?.name || 'Mahasiswa';
                    nameRow.appendChild(nameEl);

                    if (isLeader) {
                        const tag = document.createElement('span');
                        tag.className = 'rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800 shrink-0';
                        tag.textContent = isClosedState ? 'Pemenang' : 'Memimpin';
                        nameRow.appendChild(tag);
                    }

                    const dateEl = document.createElement('p');
                    dateEl.className = 'mt-0.5 text-[11px] font-medium text-slate-600';
                    dateEl.textContent = bid.formatted_time ? (bid.formatted_time + ' WIB') : 'Baru saja';

                    info.append(nameRow, dateEl);
                    leftWrap.append(rankBadge, info);

                    const amountEl = document.createElement('p');
                    amountEl.className = 'shrink-0 text-sm font-black tabular-nums ' + (isLeader ? 'text-emerald-800' : 'text-blue-700');
                    amountEl.textContent = formatRupiah(bid.bid_amount);

                    row.append(leftWrap, amountEl);
                    history.appendChild(row);
                });
            };

            const updateQuickBids = (minNextBid) => {
                const p1 = Number(minNextBid || 0);
                const p2 = bidCap > 0 ? Math.min(p1 + bidIncrement, bidCap) : (p1 + bidIncrement);
                const p3 = bidCap > 0 ? bidCap : (p1 + bidIncrement * 2);
                const presets = [p1, p2, p3];
                const buttons = document.querySelectorAll('.js-quick-bid');
                buttons.forEach((btn, idx) => {
                    if (presets[idx] !== undefined) {
                        btn.dataset.quickBid = String(presets[idx]);
                        const labelEl = btn.querySelector('.js-quick-bid-label');
                        if (labelEl) labelEl.textContent = formatRupiah(presets[idx]);
                    }
                });
            };

            const closeModal = () => {
                if (!modal) return;

                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            const openModal = () => {
                if (
                    !modal ||
                    root.dataset.auctionActive !== 'true'
                ) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                input?.focus();
            };

            document.querySelectorAll('.js-quick-bid').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (input && btn.dataset.quickBid) {
                        input.value = btn.dataset.quickBid;
                        input.focus();
                    }
                });
            });

            const showFeedback = (message, success = false) => {
                if (!feedback) return;

                feedback.textContent = message;
                feedback.className = success
                    ? 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800'
                    : 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800';
            };

            const closeAuctionUI = (winnerId = null) => {
                root.dataset.auctionActive = 'false';

                const badge = document.getElementById('auction-status-badge');

                if (badge) {
                    badge.textContent = 'Lelang Ditutup';
                    badge.className =
                        'absolute left-4 top-4 rounded-full bg-slate-800/95 px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs';
                }

                document.getElementById('closed-message')
                    ?.classList.remove('hidden');

                document.getElementById('not-started-message')
                    ?.classList.add('hidden');

                document.querySelectorAll('[data-unit]').forEach((node) => {
                    node.textContent = '00';
                });

                const isWinner = Boolean(currentUserId && winnerId && Number(winnerId) === currentUserId);
                const actionArea = document.getElementById('bid-action-area');

                if (actionArea) {
                    if (isWinner && chatUrl) {
                        actionArea.innerHTML =
                            '<div class="space-y-3">' +
                            '<div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-center text-sm font-bold text-slate-700">Lelang Ditutup</div>' +
                            '<div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-center text-xs font-semibold text-emerald-800">Selamat! Kamu adalah pemenang lelang ini. Hubungi penjual melalui Ruang Obrolan untuk koordinasi transaksi.</div>' +
                            '<a href="' + chatUrl + '" class="min-h-[48px] flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white transition hover:bg-blue-700 shadow-md shadow-blue-500/20">Hubungi Penjual &rarr;</a>' +
                            '</div>';
                    } else {
                        actionArea.innerHTML =
                            '<div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-center text-sm font-bold text-slate-700">Lelang Ditutup</div>';
                    }
                }

                const mobileStickyAction = document.getElementById('mobile-sticky-action');
                if (mobileStickyAction) {
                    if (isWinner && chatUrl) {
                        mobileStickyAction.innerHTML =
                            '<a href="' + chatUrl + '" class="shrink-0 min-h-[44px] px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs inline-flex items-center justify-center shadow-sm transition">Hubungi Penjual</a>';
                    } else {
                        mobileStickyAction.innerHTML =
                            '<span class="shrink-0 px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs">Lelang Ditutup</span>';
                    }
                }

                closeModal();
            };

            const syncAuctionState = async () => {
                if (!statusUrl) return;
                try {
                    const response = await fetch(statusUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) return;
                    const payload = await response.json();
                    if (payload.status !== 'success' || !payload.data) return;
                    const data = payload.data;

                    const formattedCurrent = formatRupiah(data.current_price);
                    const curEl = document.getElementById('current-price');
                    if (curEl) curEl.textContent = formattedCurrent;
                    const mobEl = document.getElementById('mobile-sticky-price');
                    if (mobEl) mobEl.textContent = formattedCurrent;

                    const minLabel = document.getElementById('minimum-bid-label');
                    if (minLabel) minLabel.textContent = formatRupiah(data.min_next_bid);
                    if (input && Number(input.min || 0) !== Number(data.min_next_bid)) {
                        input.min = data.min_next_bid;
                        if (Number(input.value || 0) < Number(data.min_next_bid)) {
                            input.value = data.min_next_bid;
                        }
                    }
                    updateQuickBids(data.min_next_bid);

                    const isClosedNow = Boolean(data.is_closed || data.status !== 'active');
                    renderLeaderboard(data.bid_history || [], isClosedNow);

                    if (data.time_remaining_seconds !== undefined && !isClosedNow) {
                        remainingSeconds = Math.max(0, Number(data.time_remaining_seconds));
                        timerStartedAt = performance.now();
                    }

                    if (isClosedNow) {
                        if (timerInterval) window.clearInterval(timerInterval);
                        if (leaderboardInterval) window.clearInterval(leaderboardInterval);
                        closeAuctionUI(data.winner_id || data.winner?.id || null);
                        return;
                    }

                    const leaderId = data.leader?.id ? Number(data.leader.id) : null;
                    if (currentUserId && !isOwner && !isAdmin && isVerified && !isSeller && root.dataset.auctionActive === 'true') {
                        const actionArea = document.getElementById('bid-action-area');
                        const mobileStickyAction = document.getElementById('mobile-sticky-action');
                        if (leaderId === currentUserId) {
                            if (actionArea && !actionArea.textContent.includes('penawar tertinggi')) {
                                actionArea.innerHTML =
                                    '<div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-800">Kamu sedang menjadi penawar tertinggi. Tunggu penawaran peserta lain.</div>';
                            }
                            if (mobileStickyAction) {
                                mobileStickyAction.innerHTML =
                                    '<span class="shrink-0 px-3 py-2 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-bold text-xs">Penawar Tertinggi</span>';
                            }
                        } else if (actionArea && !document.getElementById('open-bid-modal')) {
                            actionArea.innerHTML =
                                '<button id="open-bid-modal" type="button" class="w-full min-h-[48px] rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white shadow-md shadow-blue-500/20 transition hover:bg-blue-700 cursor-pointer">Tawar Sekarang</button>';
                            document.getElementById('open-bid-modal')?.addEventListener('click', openModal);
                            if (mobileStickyAction) {
                                mobileStickyAction.innerHTML =
                                    '<button type="button" id="open-bid-modal-mobile" class="shrink-0 min-h-[44px] px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs inline-flex items-center justify-center shadow-sm transition cursor-pointer">Tawar Sekarang</button>';
                                document.getElementById('open-bid-modal-mobile')?.addEventListener('click', openModal);
                            }
                        }
                    }
                } catch (_) {}
            };

            if (root.dataset.auctionActive === 'true') {
                leaderboardInterval = window.setInterval(() => {
                    if (!document.hidden) syncAuctionState();
                }, 3000);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) syncAuctionState();
                });
            }

            const notifyServerExpired = async () => {
                if (expirationRequestSent) return;

                expirationRequestSent = true;

                const csrfToken =
                    document.querySelector('meta[name="csrf-token"]')?.content;

                try {
                    const response = await fetch(root.dataset.expireUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                        },
                    });

                    const result = await response.json();

                    if (
                        response.status === 409 &&
                        result.status === 'active'
                    ) {
                        expirationRequestSent = false;

                        window.setTimeout(() => {
                            expirationRequestSent = false;
                            notifyServerExpired();
                        }, 1000);
                    }
                } catch (error) {
                    console.error('Gagal memperbarui status lelang:', error);
                    expirationRequestSent = false;
                }
            };

            const renderCountdown = () => {
                const elapsed = Math.floor(
                    (performance.now() - timerStartedAt) / 1000
                );

                const remaining = Math.max(0, remainingSeconds - elapsed);

                const units = {
                    days: Math.floor(remaining / 86400),
                    hours: Math.floor((remaining % 86400) / 3600),
                    minutes: Math.floor((remaining % 3600) / 60),
                    seconds: remaining % 60,
                };

                Object.entries(units).forEach(([unit, value]) => {
                    const node = document.querySelector(
                        `[data-unit="${unit}"]`
                    );

                    if (node) {
                        node.textContent = String(value).padStart(2, '0');
                    }
                });

                if (remaining <= 0) {
                    closeAuctionUI();
                    notifyServerExpired().then(() => syncAuctionState());

                    if (timerInterval) {
                        window.clearInterval(timerInterval);
                    }

                    return false;
                }

                return true;
            };

            if (root.dataset.auctionActive === 'true') {
                if (renderCountdown()) {
                    timerInterval = window.setInterval(() => {
                        renderCountdown();
                    }, 1000);
                }
            }

            openButton?.addEventListener('click', openModal);
            openButtonMobile?.addEventListener('click', openModal);

            document.getElementById('close-bid-modal')
                ?.addEventListener('click', closeModal);

            document.getElementById('cancel-bid-modal')
                ?.addEventListener('click', closeModal);

            modal?.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });

            if (form) {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    if (root.dataset.auctionActive !== 'true') {
                        closeAuctionUI();
                        return;
                    }

                    errorBox.classList.add('hidden');
                    submitButton.disabled = true;
                    submitButton.textContent = 'Mengirim...';

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });

                        const payload = await response.json();

                        if (!response.ok || payload.status !== 'success') {
                            if (
                                payload.message?.includes(
                                    'Waktu lelang telah berakhir'
                                )
                            ) {
                                closeAuctionUI();
                            }

                            throw new Error(
                                payload.errors?.bid_amount?.[0] ||
                                payload.message ||
                                'Penawaran gagal dikirim.'
                            );
                        }

                        const result = payload.data;
                        const formattedHighest = 'Rp ' + Number(result.highest_bid).toLocaleString('id-ID');

                        document.getElementById('current-price').textContent = formattedHighest;
                        const mobilePriceEl = document.getElementById('mobile-sticky-price');
                        if (mobilePriceEl) {
                            mobilePriceEl.textContent = formattedHighest;
                        }

                        document.getElementById('minimum-bid-label').textContent =
                            'Rp ' + Number(result.min_next_bid)
                                .toLocaleString('id-ID');

                        input.min = result.min_next_bid;
                        input.value = result.min_next_bid;

                        if (result.time_remaining_seconds !== undefined) {
                            remainingSeconds = Math.max(
                                0,
                                Number(result.time_remaining_seconds)
                            );

                            timerStartedAt = performance.now();

                            if (remainingSeconds > 0 && timerInterval === null) {
                                timerInterval = window.setInterval(() => {
                                    renderCountdown();
                                }, 1000);
                            }
                        }

                        showFeedback(payload.message, true);
                        closeModal();
                        await syncAuctionState();

                        if (result.is_closed) {
                            closeAuctionUI(result.winner_id || currentUserId);
                        } else {
                            const actionArea =
                                document.getElementById('bid-action-area');

                            if (actionArea) {
                                actionArea.innerHTML =
                                    '<div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-800">Kamu sedang menjadi penawar tertinggi. Tunggu penawaran peserta lain.</div>';
                            }

                            const mobileStickyAction = document.getElementById('mobile-sticky-action');
                            if (mobileStickyAction) {
                                mobileStickyAction.innerHTML =
                                    '<span class="shrink-0 px-3 py-2 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-bold text-xs">Penawar Tertinggi</span>';
                            }

                            openButton?.remove();
                            openButtonMobile?.remove();
                        }
                    } catch (error) {
                        errorBox.textContent = error.message;
                        errorBox.classList.remove('hidden');
                    } finally {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Kirim Penawaran';
                    }
                });
            }
        });
    </script>
</x-layouts.app>
