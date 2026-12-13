<x-layouts.app>
    <x-slot:title>
        Buka Sesi Lelang - {{ $listing->title }} - Lungsur.in
    </x-slot:title>

    @php
        $initialStartPrice = old('starting_price', (int) $listing->price);
        $initialBidIncrement = old('bid_increment', 5000);
        $initialBidCap = old('bid_cap', '');
    @endphp

    <div class="max-w-4xl mx-auto py-4 sm:py-8 px-4"
         x-data="{
            draftKey: 'lungsurin_draft_auction_create_{{ auth()->id() ?? 'guest' }}_{{ $listing->id }}',
            hasServerOld: {{ $errors->any() ? 'true' : 'false' }},
            draftRestored: false,
            isCompressing: false,
            proofError: '',
            maxProofBytes: 2 * 1024 * 1024,
            allowedMimes: ['image/jpeg', 'image/png', 'image/webp'],
            startingPrice: @js((string) $initialStartPrice),
            bidIncrement: @js((string) $initialBidIncrement),
            bidCap: @js((string) $initialBidCap),
            priceErrors: { starting_price: '', bid_increment: '', bid_cap: '' },
            previewUrl: null,

            formatField(prop) {
                const digits = String(this[prop] ?? '').replace(/[^\d]/g, '');
                this[prop] = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
                this.validateAuctionPrices();
            },

            validateAuctionPrices() {
                const startDigits = String(this.startingPrice ?? '').replace(/[^\d]/g, '');
                const incDigits = String(this.bidIncrement ?? '').replace(/[^\d]/g, '');
                const capDigits = String(this.bidCap ?? '').replace(/[^\d]/g, '');

                const start = startDigits ? parseInt(startDigits, 10) : 0;
                const inc = incDigits ? parseInt(incDigits, 10) : 0;
                const cap = capDigits ? parseInt(capDigits, 10) : 0;

                this.priceErrors = { starting_price: '', bid_increment: '', bid_cap: '' };

                if (!startDigits || start < 1000) {
                    this.priceErrors.starting_price = 'Harga awal lelang minimal Rp 1.000.';
                } else if (start % 1000 !== 0) {
                    this.priceErrors.starting_price = 'Harga awal lelang harus kelipatan bulat Rp 1.000 (contoh: 50.000).';
                }

                if (!incDigits || inc < 1000) {
                    this.priceErrors.bid_increment = 'Kelipatan tawaran minimal Rp 1.000.';
                } else if (inc % 1000 !== 0) {
                    this.priceErrors.bid_increment = 'Kelipatan tawaran harus kelipatan bulat Rp 1.000 (contoh: 5.000).';
                }

                if (!capDigits || cap < 2000) {
                    this.priceErrors.bid_cap = 'Harga Buy-Out minimal Rp 2.000.';
                } else if (cap % 1000 !== 0) {
                    this.priceErrors.bid_cap = 'Harga Buy-Out harus kelipatan bulat Rp 1.000 (contoh: 200.000).';
                } else if (cap <= start) {
                    this.priceErrors.bid_cap = 'Harga Buy-Out harus lebih besar dari harga awal lelang.';
                }

                return !this.priceErrors.starting_price && !this.priceErrors.bid_increment && !this.priceErrors.bid_cap;
            },

            init() {
                if (!this.hasServerOld) {
                    try {
                        const raw = localStorage.getItem(this.draftKey);
                        if (raw) {
                            const saved = JSON.parse(raw);
                            let restoredAny = false;
                            if (saved.startingPrice) { this.startingPrice = String(saved.startingPrice); restoredAny = true; }
                            if (saved.bidIncrement) { this.bidIncrement = String(saved.bidIncrement); restoredAny = true; }
                            if (saved.bidCap) { this.bidCap = String(saved.bidCap); restoredAny = true; }
                            if (restoredAny) this.draftRestored = true;
                        }
                    } catch (_) {}
                } else {
                    this.saveDraft();
                }

                ['startingPrice', 'bidIncrement', 'bidCap'].forEach((k) => {
                    this.$watch(k, () => this.saveDraft());
                });
            },

            saveDraft() {
                try {
                    localStorage.setItem(this.draftKey, JSON.stringify({
                        startingPrice: this.startingPrice,
                        bidIncrement: this.bidIncrement,
                        bidCap: this.bidCap,
                    }));
                } catch (_) {}
            },

            clearDraft() {
                try { localStorage.removeItem(this.draftKey); } catch (_) {}
                this.startingPrice = @js((string) ((int) $listing->price));
                this.bidIncrement = '5000';
                this.bidCap = '';
                this.draftRestored = false;
            },

            clearProof() {
                if (this.previewUrl) {
                    URL.revokeObjectURL(this.previewUrl);
                    this.previewUrl = null;
                }
                if (this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
            },

            async handleProofChange(event) {
                const rawFile = event.target.files[0];
                this.proofError = '';

                if (!rawFile) {
                    this.clearProof();
                    return;
                }

                if (!this.allowedMimes.includes(rawFile.type)) {
                    this.proofError = 'Format file tidak didukung. Gunakan foto JPG, PNG, atau WEBP.';
                    this.clearProof();
                    return;
                }

                if (rawFile.size > this.maxProofBytes) {
                    const sizeMb = (rawFile.size / (1024 * 1024)).toFixed(2);
                    this.proofError = 'Ukuran bukti pembayaran (' + sizeMb + ' MB) melebihi batas maksimal 2 MB. Silakan pilih file yang lebih kecil atau kompres terlebih dahulu.';
                    this.clearProof();
                    return;
                }

                this.isCompressing = true;
                try {
                    const optimized = typeof window.compressImageFile === 'function'
                        ? await window.compressImageFile(rawFile, { maxWidth: 1200, maxHeight: 1200, maxBytes: 450 * 1024 })
                        : rawFile;

                    if (optimized.size > this.maxProofBytes) {
                        this.proofError = 'Ukuran bukti pembayaran setelah diproses masih melebihi batas maksimal 2 MB.';
                        this.clearProof();
                        return;
                    }

                    if (optimized !== rawFile) {
                        const dt = new DataTransfer();
                        dt.items.add(optimized);
                        event.target.files = dt.files;
                    }
                    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                    this.previewUrl = URL.createObjectURL(optimized);
                } catch (err) {
                    this.proofError = 'Gagal memproses gambar bukti pembayaran. Silakan coba gambar lain.';
                    this.clearProof();
                } finally {
                    this.isCompressing = false;
                }
            },

            handleAuctionSubmit(event) {
                const pricesOk = this.validateAuctionPrices();
                if (!pricesOk) {
                    event.preventDefault();
                    const firstErrId = this.priceErrors.starting_price
                        ? 'starting_price'
                        : (this.priceErrors.bid_increment ? 'bid_increment' : 'bid_cap');
                    const el = document.getElementById(firstErrId);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        el.focus();
                    }
                    return;
                }

                const file = this.$refs.fileInput?.files?.[0];
                if (!file || this.proofError) {
                    event.preventDefault();
                    if (!this.proofError) {
                        this.proofError = 'Harap unggah foto bukti pembayaran maksimal 2 MB sebelum mengajukan lelang.';
                    }
                    return;
                }
                try { localStorage.removeItem(this.draftKey); } catch (_) {}
            }
         }">

        {{-- Tombol Kembali & Breadcrumb --}}
        <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
            <a href="{{ route('dagangan.index') }}"
               onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
               class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-emerald-300 hover:text-emerald-700 shadow-2xs transition">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali</span>
            </a>
            <nav class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
                <span>/</span>
                <a href="{{ route('auctions.index') }}" class="hover:text-blue-600 transition">Lelang</a>
                <span>/</span>
                <a href="{{ route('auctions.create') }}" class="hover:text-blue-600 transition">Pilih Barang</a>
                <span>/</span>
                <span class="text-slate-800 font-semibold truncate">{{ $listing->title }}</span>
            </nav>
        </div>

        {{-- Header Banner --}}
        <div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-emerald-600/20 mb-8 relative overflow-hidden">
            <div class="relative z-10 max-w-xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-white text-xs font-bold mb-3">
                    Fitur Lelang Komunitas Mahasiswa
                </span>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight mb-2">
                    Buka Sesi Lelang Barangmu!
                </h1>
                <p class="text-emerald-50 text-sm leading-relaxed">
                    Biarkan sesama mahasiswa menawar barangmu dengan harga terbaik. Cukup biaya buka sesi lelang sebesar <strong>Rp {{ number_format($openingFee, 0, ',', '.') }}</strong> via QRIS Statis.
                </p>
            </div>
            <div class="absolute right-6 -bottom-4 text-white/10 select-none pointer-events-none hidden md:block">
                <x-icon name="gavel" class="w-32 h-32" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Kolom Kiri: Preview Barang & Info Paket Lelang --}}
            <div class="lg:col-span-5 space-y-6">
                {{-- Preview Barang --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                            Barang yang Akan Dilelang
                        </h2>
                        <a href="{{ route('auctions.create') }}" class="text-[11px] font-bold text-blue-600 hover:underline">
                            Ganti Produk &rarr;
                        </a>
                    </div>

                    <div class="flex gap-3.5 items-center">
                        <div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0">
                            @if ($listing->photo_url)
                                <img src="{{ $listing->photo_url }}" alt="{{ $listing->title }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">No Foto</div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded bg-blue-50 text-blue-700 mb-1">
                                {{ $listing->category->name ?? 'Kategori' }}
                            </span>
                            <h3 class="font-bold text-sm text-slate-800 truncate" title="{{ $listing->title }}">
                                {{ $listing->title }}
                            </h3>
                            <p class="text-xs font-black text-blue-600 mt-0.5">
                                Harga Jual: Rp {{ number_format($listing->price, 0, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    @if ($listing->auction?->latestPayment?->isRejected())
                        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                            <div class="font-bold mb-0.5">Pembayaran sebelumnya ditolak Admin:</div>
                            <p class="text-[11px] text-rose-700">{{ $listing->auction->latestPayment->rejection_note }}</p>
                        </div>
                    @endif
                </div>

                {{-- Rincian Biaya & Keuntungan Lelang --}}
                <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-6 shadow-md">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <span class="text-xs font-bold text-emerald-400 uppercase tracking-wider">Biaya Pembukaan Sesi</span>
                            <h3 class="text-xl font-black mt-1">Buka Sesi Lelang</h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-400 text-slate-950 text-xs font-black">
                            Sekali Bayar
                        </span>
                    </div>

                    <div class="mb-6">
                        <span class="text-3xl font-black text-white">Rp {{ number_format($openingFee, 0, ',', '.') }}</span>
                        <span class="text-slate-400 text-xs">/ 1 sesi lelang</span>
                    </div>

                    <ul class="space-y-2.5 text-xs text-slate-300">
                        <li class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Tampil di halaman Papan Lelang Mahasiswa</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Sistem penawaran real-time &amp; fitur Anti-Sniping</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Countdown dimulai setelah diverifikasi Admin</span>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Kolom Kanan: Form Aturan Lelang & Pembayaran QRIS --}}
            <div class="lg:col-span-7">
                <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
                    <form action="{{ route('auctions.payment.store', $listing->id) }}" method="POST" enctype="multipart/form-data" @submit="handleAuctionSubmit($event)" class="space-y-6">
                        @csrf
                        <input type="hidden" name="payment_channel" value="qris">

                        <div x-cloak x-show="draftRestored" class="px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-900">
                            <span class="font-semibold">Draf pengaturan lelang dipulihkan otomatis. Silakan unggah ulang bukti QRIS jika halaman sempat dimuat ulang.</span>
                            <button type="button" @click="clearDraft()" class="px-2.5 py-1 rounded-lg bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-100 font-bold cursor-pointer">
                                Reset Draf
                            </button>
                        </div>

                        {{-- Step 1: Pengaturan Sesi Lelang --}}
                        <div class="space-y-4">
                            <div class="border-b border-slate-100 pb-3">
                                <h2 class="text-lg font-bold text-slate-900">1. Pengaturan Sesi Lelang</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Tentukan harga pembuka, kelipatan penawaran, dan harga Buy-Out.</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Harga Awal --}}
                                <div>
                                    <label for="starting_price" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Harga Awal Lelang (Rp) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           name="starting_price"
                                           id="starting_price"
                                           x-model="startingPrice"
                                           @input="formatField('startingPrice')"
                                           @blur="formatField('startingPrice')"
                                           placeholder="Contoh: 50.000"
                                           required
                                           :class="priceErrors.starting_price ? 'border-rose-400 focus:ring-rose-500' : 'border-slate-200 focus:ring-emerald-500'"
                                           class="w-full min-h-[44px] rounded-xl border px-3.5 py-2.5 text-base sm:text-xs font-bold text-slate-800 focus:outline-none focus:ring-2">
                                    <p class="text-[11px] text-slate-500 mt-1">Kelipatan bulat Rp 1.000 (titik otomatis diformat).</p>
                                    <p x-cloak x-show="priceErrors.starting_price" x-text="priceErrors.starting_price" class="text-rose-600 text-xs mt-1 font-semibold"></p>
                                    @error('starting_price')
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Kelipatan Bid --}}
                                <div>
                                    <label for="bid_increment" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Kelipatan Penawaran (Rp) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           name="bid_increment"
                                           id="bid_increment"
                                           x-model="bidIncrement"
                                           @input="formatField('bidIncrement')"
                                           @blur="formatField('bidIncrement')"
                                           placeholder="Contoh: 5.000"
                                           required
                                           :class="priceErrors.bid_increment ? 'border-rose-400 focus:ring-rose-500' : 'border-slate-200 focus:ring-emerald-500'"
                                           class="w-full min-h-[44px] rounded-xl border px-3.5 py-2.5 text-base sm:text-xs font-bold text-slate-800 focus:outline-none focus:ring-2">
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        @foreach ([1000, 5000, 10000, 25000] as $inc)
                                            <button type="button"
                                                    @click="bidIncrement = '{{ number_format($inc, 0, ',', '.') }}'; validateAuctionPrices()"
                                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 hover:bg-emerald-100 text-slate-600 hover:text-emerald-700 transition cursor-pointer">
                                                Rp {{ number_format($inc, 0, ',', '.') }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <p x-cloak x-show="priceErrors.bid_increment" x-text="priceErrors.bid_increment" class="text-rose-600 text-xs mt-1 font-semibold"></p>
                                    @error('bid_increment')
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                {{-- Harga Buy-Out (Wajib Diisi) --}}
                                <div>
                                    <label for="bid_cap" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Harga Buy-Out / Maksimal (Rp) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           name="bid_cap"
                                           id="bid_cap"
                                           x-model="bidCap"
                                           @input="formatField('bidCap')"
                                           @blur="formatField('bidCap')"
                                           placeholder="Contoh: 200.000"
                                           required
                                           :class="priceErrors.bid_cap ? 'border-rose-400 focus:ring-rose-500' : 'border-slate-200 focus:ring-emerald-500'"
                                           class="w-full min-h-[44px] rounded-xl border px-3.5 py-2.5 text-base sm:text-xs font-bold text-slate-800 focus:outline-none focus:ring-2">
                                    <p class="text-[11px] text-slate-600 mt-1">Wajib lebih tinggi dari harga awal (kelipatan bulat Rp 1.000).</p>
                                    <p x-cloak x-show="priceErrors.bid_cap" x-text="priceErrors.bid_cap" class="text-rose-600 text-xs mt-1 font-semibold"></p>
                                    @error('bid_cap')
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Step 2: Instruksi Pembayaran QRIS Statis (Rp 5.000) --}}
                        <div class="space-y-4 pt-2 border-t border-slate-100">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">2. Pembayaran Biaya Buka Lelang (QRIS Statis)</h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Scan kode QRIS di bawah ini dan bayar tepat senilai <strong>Rp {{ number_format($openingFee, 0, ',', '.') }}</strong>.
                                </p>
                            </div>

                            <x-qris-static-box :amount="5000" accent="emerald" />

                            {{-- Banner Metode Pembayaran --}}
                            <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200/70 p-3.5 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                                        <x-icon name="gavel" class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">Metode Pembayaran</div>
                                        <div class="text-[11px] text-slate-600 font-medium">QRIS Statis Lungsur.in (Semua Bank &amp; e-Wallet)</div>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-wider">
                                    QRIS Statis
                                </span>
                            </div>

                            {{-- Upload Bukti Pembayaran --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Unggah Foto Struk / Screenshot Bukti Pembayaran QRIS <span class="text-rose-500">*</span>
                                </label>

                                <div class="border-2 border-dashed border-slate-300 rounded-2xl p-4 sm:p-6 text-center hover:border-emerald-400 transition bg-slate-50/50">
                                    <template x-if="previewUrl">
                                        <div class="mb-4">
                                            <img :src="previewUrl" alt="Pratinjau Struk" class="max-h-48 mx-auto rounded-xl shadow-md border border-slate-200 object-contain">
                                            <button type="button" @click="clearProof(); proofError = ''" class="mt-2 min-h-[44px] px-3 py-1.5 text-xs font-bold text-rose-700 hover:text-rose-800 hover:underline cursor-pointer">
                                                Ganti Foto
                                            </button>
                                        </div>
                                    </template>

                                    <div x-show="!previewUrl">
                                        <svg class="w-10 h-10 mx-auto text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <div class="text-xs text-slate-600 font-medium mb-1">
                                            Klik untuk memilih berkas struk pembayaran QRIS
                                        </div>
                                        <div class="text-[11px] text-slate-600 font-semibold mb-3">
                                            JPG, PNG, atau WEBP (Batas maksimal 2 MB)
                                        </div>
                                    </div>

                                    <input type="file"
                                           name="proof_image"
                                           id="proof_image"
                                           x-ref="fileInput"
                                           accept="image/png,image/jpeg,image/webp"
                                           required
                                           @change="handleProofChange($event)"
                                           class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer">
                                </div>
                                <div x-show="proofError" x-cloak role="alert" class="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800" x-text="proofError"></div>
                                @error('proof_image')
                                    <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Submit Button --}}
                        <div class="pt-2 flex flex-col sm:flex-row items-center gap-3">
                            <button type="submit"
                                    class="w-full sm:flex-1 py-3 px-6 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm tracking-wide shadow-md shadow-emerald-600/20 transition cursor-pointer flex items-center justify-center gap-2">
                                <x-icon name="gavel" class="w-4 h-4 shrink-0" />
                                <span>Kirim Bukti QRIS &amp; Ajukan Buka Lelang (Rp {{ number_format($openingFee, 0, ',', '.') }})</span>
                            </button>
                            <a href="{{ route('auctions.create') }}"
                               class="w-full sm:w-auto py-3 px-5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold text-xs text-center transition">
                                Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
