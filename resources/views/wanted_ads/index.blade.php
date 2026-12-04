<x-layouts.app>
    <x-slot:title>
        Papan Barang Dicari (Wanted Ads) - Lungsur.in
    </x-slot:title>

    @php
        $isUserSeller = auth()->check() && auth()->user()->isSeller();
        $isUserBuyer = auth()->check() && !auth()->user()->isSeller();
        $myListingsPayload = $myActiveListings->map(function ($item) {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'price' => (float) $item->price,
                'formatted_price' => number_format($item->price, 0, ',', '.'),
                'category_name' => $item->category->name ?? 'Lainnya',
                'photo_url' => $item->photo_url,
                'url' => route('listings.show', $item->id),
            ];
        })->values();
        $hasActiveFilter = !empty($search) || !empty($categoryParam);
    @endphp

    <div class="space-y-6 sm:space-y-8" 
         x-data="{ 
             draftKey: 'lungsurin_draft_wanted_create_{{ auth()->id() ?? 'guest' }}',
             hasServerOld: {{ $errors->any() && old('form_mode', 'create') === 'create' ? 'true' : 'false' }},
             draftRestored: false,
             wantedTitle: @js(old('form_mode', 'create') === 'create' ? old('title', '') : ''),
             wantedCategoryId: @js((string) (old('form_mode', 'create') === 'create' ? old('category_id', '') : '')),
             wantedBudgetMax: @js((string) (old('form_mode', 'create') === 'create' ? old('budget_max', '') : '')),
             wantedAddresses: @js(old('form_mode', 'create') === 'create' ? old('addresses', '') : ''),
             wantedDescription: @js(old('form_mode', 'create') === 'create' ? old('description', '') : ''),

             createModalOpen: {{ $errors->any() && $isUserBuyer && old('form_mode', 'create') === 'create' ? 'true' : 'false' }},
             editModalOpen: {{ $errors->any() && $isUserBuyer && old('form_mode') === 'edit' ? 'true' : 'false' }},
             editingAdId: @js(old('form_mode') === 'edit' ? old('editing_ad_id') : null),
             editTitle: @js(old('form_mode') === 'edit' ? old('title', '') : ''),
             editCategoryId: @js((string) (old('form_mode') === 'edit' ? old('category_id', '') : '')),
             editBudgetMax: @js((string) (old('form_mode') === 'edit' ? old('budget_max', '') : '')),
             editAddresses: @js(old('form_mode') === 'edit' ? old('addresses', '') : ''),
             editDescription: @js(old('form_mode') === 'edit' ? old('description', '') : ''),
             offerModalOpen: false,
             offerSubmitting: false,
             offerNote: '',
             chatUnavailable: false,
             showDeleteModal: false,
             deleteTitle: '',
             deleteAction: '',
             isDeleting: false,
             selectedAd: {
                 id: null,
                 title: '',
                 category: '',
                 budget_max: 0,
                 formatted_budget: '',
                 buyer_name: '',
                 buyer_campus: '',
                 addresses: '',
                 description: ''
             },
             selectedListingId: null,
             myListings: {{ \Illuminate\Support\Js::from($myListingsPayload) }},

             init() {
                 if (!this.hasServerOld) {
                     try {
                         const raw = localStorage.getItem(this.draftKey);
                         if (raw) {
                             const saved = JSON.parse(raw);
                             let restoredAny = false;
                             const fields = {
                                 wantedTitle: 'title',
                                 wantedCategoryId: 'category_id',
                                 wantedBudgetMax: 'budget_max',
                                 wantedAddresses: 'addresses',
                                 wantedDescription: 'description',
                             };
                             Object.entries(fields).forEach(([prop, key]) => {
                                 if (saved[key] !== undefined && saved[key] !== null && String(saved[key]).trim() !== '') {
                                     this[prop] = String(saved[key]);
                                     restoredAny = true;
                                 }
                             });
                             if (restoredAny) this.draftRestored = true;
                         }
                     } catch (_) {}
                 } else {
                     this.saveWantedDraft();
                 }

                 ['wantedTitle', 'wantedCategoryId', 'wantedBudgetMax', 'wantedAddresses', 'wantedDescription'].forEach((prop) => {
                     this.$watch(prop, () => this.saveWantedDraft());
                 });
             },

             saveWantedDraft() {
                 try {
                     localStorage.setItem(this.draftKey, JSON.stringify({
                         title: this.wantedTitle,
                         category_id: this.wantedCategoryId,
                         budget_max: this.wantedBudgetMax,
                         addresses: this.wantedAddresses,
                         description: this.wantedDescription,
                     }));
                 } catch (_) {}
             },

             clearWantedDraft() {
                 try { localStorage.removeItem(this.draftKey); } catch (_) {}
                 this.wantedTitle = '';
                 this.wantedCategoryId = '';
                 this.wantedBudgetMax = '';
                 this.wantedAddresses = '';
                 this.wantedDescription = '';
                 this.draftRestored = false;
             },

             openOffer(ad) {
                 this.selectedAd = ad;
                 this.selectedListingId = this.myListings.length > 0 ? this.myListings[0].id : null;
                 this.offerNote = '';
                 this.offerSubmitting = false;
                 this.chatUnavailable = false;
                 this.offerModalOpen = true;
             },

             openEdit(ad) {
                 this.editingAdId = ad.id;
                 this.editTitle = ad.title || '';
                 this.editCategoryId = String(ad.category_id || '');
                 this.editBudgetMax = String(Math.round(Number(ad.budget_max || 0)));
                 this.editAddresses = ad.addresses || '';
                 this.editDescription = ad.description || '';
                 this.editModalOpen = true;
             },

             getSelectedListing() {
                 return this.myListings.find(l => l.id === this.selectedListingId) || null;
             },

             openDeleteModal(title, action) {
                 this.deleteTitle = title;
                 this.deleteAction = action;
                 this.isDeleting = false;
                 this.showDeleteModal = true;
                 document.body.style.overflow = 'hidden';
             },

             closeDeleteModal() {
                 if (this.isDeleting) {
                     return;
                 }
                 this.showDeleteModal = false;
                 document.body.style.overflow = '';
             },

             confirmDelete() {
                 if (this.isDeleting || !this.deleteAction) {
                     return;
                 }
                 this.isDeleting = true;
                 const form = this.$refs.deleteWantedAdForm;
                 form.action = this.deleteAction;
                 form.submit();
             }
         }"
         @pageshow.window="isDeleting = false; showDeleteModal = false; document.body.style.overflow = ''">

        <section class="rounded-3xl border border-blue-100/70 bg-gradient-to-br from-blue-50 via-sky-50/60 to-white p-5 sm:p-8 lg:p-9 relative overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center relative z-10">
                <div class="lg:col-span-8 space-y-3.5 sm:space-y-4">
                    @if ($isUserSeller)
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200/90 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Mode Penjual Aktif</span>
                            <span class="text-amber-400" aria-hidden="true">&bull;</span>
                            <span>Papan Kebutuhan Pembeli</span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-snug">
                            Temukan Pembeli yang <span class="text-emerald-700">Mencari Perlengkapan</span> Dagangan Anda
                        </h1>

                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-2xl">
                            Mahasiswa pembeli mengumumkan perlengkapan kos yang mereka butuhkan di sini. Sebagai penjual, Anda dapat langsung <strong class="font-bold text-slate-800">menawarkan barang dagangan</strong> ke pembeli yang sesuai dengan budget maksimalnya.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-2.5 sm:gap-3">
                            <a href="{{ route('katalog.pasang') }}"
                               class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold px-5 sm:px-6 py-2.5 rounded-2xl shadow-sm shadow-emerald-700/20 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>Pasang Iklan Barang di Katalog</span>
                            </a>

                            <form action="{{ route('user.switch_mode') }}" method="POST" class="w-full sm:w-auto inline">
                                @csrf
                                <input type="hidden" name="mode" value="buyer">
                                <button type="submit"
                                        class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-white hover:bg-slate-50 text-blue-700 text-xs sm:text-sm font-bold px-5 py-2.5 rounded-2xl border border-blue-200 shadow-2xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                        title="Beralih ke Mode Pembeli jika Anda ingin memasang pengumuman barang yang Anda cari">
                                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                    <span>Beralih ke Mode Pembeli</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-blue-700 border border-blue-200 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                            <span>Papan Kebutuhan Mahasiswa</span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-snug">
                            Lagi Cari Perlengkapan Kos? <span class="text-blue-600">Umumkan di Sini</span>
                        </h1>

                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-2xl">
                            Belum menemukan perabot atau perlengkapan kos yang cocok di katalog? Pasang pengumuman barang yang kamu cari secara <strong class="font-bold text-slate-800">gratis</strong> agar penjual sesama mahasiswa Malang bisa langsung menawarkannya lewat obrolan.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-2.5 sm:gap-3">
                            @if ($isUserBuyer)
                                <button type="button"
                                        @click="createModalOpen = true"
                                        class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-5 sm:px-6 py-2.5 rounded-2xl shadow-sm shadow-blue-600/20 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Pasang Kebutuhan Baru</span>
                                </button>
                            @else
                                <a href="{{ route('login') }}"
                                   class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-5 sm:px-6 py-2.5 rounded-2xl shadow-sm shadow-blue-600/20 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Masuk untuk Pasang Kebutuhan</span>
                                </a>
                            @endif

                            <a href="{{ url('/') }}"
                               class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold px-5 py-2.5 rounded-2xl border border-slate-200 shadow-2xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <span>Jelajahi Katalog Barang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-4 hidden lg:block">
                    <div class="bg-white/95 p-5 rounded-2xl border border-blue-100 shadow-xs space-y-3.5">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                            <span class="text-xs font-black text-slate-900 uppercase tracking-wider">Alur Wanted Ads</span>
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/70">
                                {{ $wantedAds->total() }} Aktif
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                </svg>
                            </div>
                            <div class="text-xs min-w-0">
                                <div class="font-bold text-slate-900">Publikasi Terbuka &amp; Gratis</div>
                                <div class="text-slate-600">Tampilkan barang kos yang dicari</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                            </div>
                            <div class="text-xs min-w-0">
                                <div class="font-bold text-slate-900">Terhubung ke Obrolan</div>
                                <div class="text-slate-600">Penjual menawarkan langsung di chat</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="text-xs min-w-0">
                                <div class="font-bold text-slate-900">Budget Maksimal Jelas</div>
                                <div class="text-slate-600">Kesepakatan COD sesuai anggaran</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section aria-label="Pencarian dan filter permintaan barang">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-xs space-y-3.5">
                <form action="{{ route('wanted-ads.index') }}" method="GET" class="flex flex-col md:flex-row items-stretch md:items-center gap-2.5 sm:gap-3">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               name="q"
                               value="{{ $search ?? '' }}"
                               aria-label="Cari barang yang sedang dicari mahasiswa"
                               class="w-full min-h-[44px] pl-10 pr-4 py-2.5 text-base sm:text-sm rounded-xl border border-slate-300/80 bg-slate-50/70 text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                    </div>

                    <div class="relative w-full md:w-60 shrink-0">
                        <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <select name="category"
                                aria-label="Filter kategori kebutuhan"
                                class="w-full min-h-[44px] pl-10 pr-4 py-2.5 text-base sm:text-sm rounded-xl border border-slate-300/80 bg-slate-50/70 text-slate-800 font-medium focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ ($categoryParam ?? '') === $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 w-full md:w-auto shrink-0">
                        <button type="submit"
                                class="flex-1 md:flex-initial min-h-[44px] inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm px-6 py-2.5 rounded-xl shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Cari</span>
                        </button>
                        @if ($hasActiveFilter)
                            <a href="{{ route('wanted-ads.index') }}"
                               class="min-h-[44px] inline-flex items-center justify-center text-xs font-bold text-rose-700 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 px-4 py-2.5 rounded-xl border border-rose-200 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                @if ($categories->isNotEmpty())
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-3 border-t border-slate-100">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider shrink-0 mr-1">Kategori:</span>
                        <a href="{{ route('wanted-ads.index', array_filter(['q' => $search])) }}"
                           class="min-h-[36px] shrink-0 inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {{ empty($categoryParam) ? 'bg-blue-600 text-white border-blue-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200' }}">
                            Semua
                        </a>
                        @foreach ($categories as $cat)
                            @php
                                $isCatActive = ($categoryParam ?? '') === $cat->slug;
                            @endphp
                            <a href="{{ route('wanted-ads.index', array_filter(['q' => $search, 'category' => $cat->slug])) }}"
                               class="min-h-[36px] shrink-0 inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {{ $isCatActive ? 'bg-blue-600 text-white border-blue-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200' }}">
                                {{ $cat->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-4 sm:space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200/80">
                <div class="flex items-start gap-2.5 sm:gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                                Daftar Kebutuhan Terkini
                            </h2>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/70">
                                {{ $wantedAds->total() }} Permintaan
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                            @if ($hasActiveFilter)
                                Menampilkan {{ $wantedAds->total() }} permintaan
                                @if (!empty($search))
                                    untuk kata kunci <span class="font-bold text-slate-800">"{{ $search }}"</span>
                                @endif
                                @if (!empty($categoryParam))
                                    <span class="text-blue-700 font-bold">&bull; Kategori: {{ $categories->firstWhere('slug', $categoryParam)?->name ?? ucfirst($categoryParam) }}</span>
                                @endif
                            @elseif ($isUserSeller)
                                Punya barang yang dicari di bawah? Pilih <strong class="font-bold text-slate-800">Tawari Barang Dagangan</strong> untuk terhubung ke chat pembeli.
                            @else
                                Forum kebutuhan perlengkapan kos mahasiswa Malang. Penjual akan langsung menawarkan barang yang cocok.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($isUserBuyer)
                    <button type="button"
                            @click="createModalOpen = true"
                            class="min-h-[44px] inline-flex items-center justify-center gap-1.5 text-xs font-bold text-blue-700 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 border border-blue-200/80 px-4 py-2.5 rounded-xl transition self-start sm:self-auto shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Pasang Kebutuhan Baru</span>
                    </button>
                @elseif ($isUserSeller)
                    <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200/80 self-start sm:self-auto shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <span>Anda dapat menawari pembeli di bawah ini</span>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                @forelse ($wantedAds as $ad)
                    @php
                        $isOwnAd = auth()->check() && auth()->id() === (int) $ad->user_id;
                    @endphp
                    <article class="bg-white rounded-2xl border border-slate-200/90 hover:border-blue-300 shadow-2xs hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 p-4 sm:p-5 flex flex-col justify-between gap-4 group">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="inline-flex items-center font-bold text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-100 text-[11px] truncate">
                                        {{ $ad->category->name ?? 'Lainnya' }}
                                    </span>
                                    @if ($isOwnAd)
                                        <span class="inline-flex items-center font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-200 text-[10px] shrink-0">
                                            Milikmu
                                        </span>
                                    @endif
                                </div>
                                <span class="text-slate-500 font-medium text-[11px] shrink-0">
                                    {{ $ad->created_at->diffForHumans() }}
                                </span>
                            </div>

                            <h3 class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-blue-700 transition leading-snug line-clamp-2">
                                {{ $ad->title }}
                            </h3>

                            <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">
                                {{ $ad->description }}
                            </p>
                        </div>

                        <div class="space-y-3 pt-3 border-t border-slate-100">
                            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-slate-600">Budget Maksimal</span>
                                    <span class="text-sm sm:text-base font-black text-emerald-700 tabular-nums">
                                        Rp {{ number_format($ad->budget_max, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/70 flex items-center gap-1.5 text-[11px] text-slate-700" title="{{ $ad->addresses }}">
                                    <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate font-medium">{{ $ad->addresses }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-extrabold flex items-center justify-center text-xs shrink-0">
                                    {{ strtoupper(substr($ad->user->name ?? 'U', 0, 1)) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-slate-900 truncate text-xs">{{ $ad->user->name ?? 'Mahasiswa' }}</div>
                                    <div class="text-[11px] font-medium text-slate-600 truncate">{{ $ad->user->campus ?? 'Mahasiswa Malang' }}</div>
                                </div>
                            </div>

                            <div class="pt-0.5 flex items-center gap-2">
                                @if ($isOwnAd || (auth()->check() && auth()->user()->role === 'admin'))
                                    <button type="button"
                                            @click="openEdit({
                                                id: {{ $ad->id }},
                                                title: {{ \Illuminate\Support\Js::from($ad->title) }},
                                                category_id: {{ (int) $ad->category_id }},
                                                budget_max: {{ (float) $ad->budget_max }},
                                                addresses: {{ \Illuminate\Support\Js::from($ad->addresses) }},
                                                description: {{ \Illuminate\Support\Js::from($ad->description) }}
                                            })"
                                            class="flex-1 min-h-[44px] py-2.5 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 font-bold text-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                        Edit
                                    </button>
                                    <button type="button"
                                            @click="openDeleteModal({{ \Illuminate\Support\Js::from($ad->title) }}, {{ \Illuminate\Support\Js::from(route('wanted-ads.destroy', $ad->id)) }})"
                                            class="flex-1 min-h-[44px] py-2.5 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                @elseif ($isUserSeller)
                                    <button type="button"
                                            @click="openOffer({
                                                id: {{ $ad->id }},
                                                title: {{ \Illuminate\Support\Js::from($ad->title) }},
                                                category: {{ \Illuminate\Support\Js::from($ad->category->name ?? 'Lainnya') }},
                                                budget_max: {{ (float) $ad->budget_max }},
                                                formatted_budget: {{ \Illuminate\Support\Js::from(number_format($ad->budget_max, 0, ',', '.')) }},
                                                buyer_name: {{ \Illuminate\Support\Js::from($ad->user->name ?? 'Mahasiswa') }},
                                                buyer_campus: {{ \Illuminate\Support\Js::from($ad->user->campus ?? 'Mahasiswa Malang') }},
                                                addresses: {{ \Illuminate\Support\Js::from($ad->addresses) }},
                                                description: {{ \Illuminate\Support\Js::from($ad->description) }}
                                            })"
                                            class="w-full min-h-[44px] text-center py-2.5 px-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-xs cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                        <span>Tawari Barang Dagangan</span>
                                    </button>
                                @else
                                    <a href="{{ route('home', ['q' => $ad->title]) }}"
                                       class="w-full min-h-[44px] text-center py-2.5 px-3 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200/80 font-bold text-xs transition flex items-center justify-center gap-1.5 shadow-2xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                        <span>Cek Barang Serupa di Katalog</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-3xl border border-dashed border-slate-300 bg-white p-8 sm:p-12 text-center space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                            @if ($hasActiveFilter)
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            @else
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">
                                {{ $hasActiveFilter ? 'Permintaan Barang Tidak Ditemukan' : 'Belum Ada Permintaan Barang' }}
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                                @if ($hasActiveFilter)
                                    Belum ada pengumuman barang dicari yang cocok dengan kata kunci atau kategori yang dipilih.
                                @else
                                    Saat ini belum ada pengumuman barang kos yang dicari mahasiswa. Kamu bisa menjadi yang pertama memasang kebutuhanmu.
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                            @if ($hasActiveFilter)
                                <a href="{{ route('wanted-ads.index') }}"
                                   class="min-h-[44px] inline-flex items-center justify-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <span>&larr; Tampilkan Semua Permintaan</span>
                                </a>
                            @elseif ($isUserBuyer)
                                <button type="button"
                                        @click="createModalOpen = true"
                                        class="min-h-[44px] inline-flex items-center justify-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Pasang Kebutuhan Sekarang</span>
                                </button>
                            @elseif (!auth()->check())
                                <a href="{{ route('login') }}"
                                   class="min-h-[44px] inline-flex items-center justify-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <span>Masuk untuk Pasang Kebutuhan</span>
                                </a>
                            @endif
                        </div>
                        <h3 class="text-base font-bold text-slate-900">Belum Ada Permintaan Barang</h3>
                        <p class="text-xs text-slate-600 max-w-md mx-auto">
                            Saat ini belum ada pengumuman barang yang dicari mahasiswa.
                        </p>
                        @if ($isUserBuyer)
                            <button type="button" 
                                    @click="createModalOpen = true" 
                                    class="min-h-[44px] inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <span>Pasang Kebutuhan Sekarang</span>
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($wantedAds instanceof \Illuminate\Pagination\LengthAwarePaginator && $wantedAds->hasPages())
                @php
                    $currentPage = $wantedAds->currentPage();
                    $lastPage = $wantedAds->lastPage();
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($lastPage, $currentPage + 2);
                @endphp
                <nav aria-label="Navigasi halaman Wanted Ads" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-5 border-t border-slate-200/80">
                    <p class="text-xs sm:text-sm text-slate-600 font-medium">
                        Menampilkan <span class="font-bold text-slate-900">{{ $wantedAds->firstItem() }} sampai {{ $wantedAds->lastItem() }}</span> dari <span class="font-bold text-slate-900">{{ $wantedAds->total() }}</span> permintaan
                    </p>

                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        @if ($wantedAds->onFirstPage())
                            <span class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-400 border border-slate-200 bg-slate-50 cursor-not-allowed select-none">
                                &larr; Sebelumnya
                            </span>
                        @else
                            <a href="{{ $wantedAds->previousPageUrl() }}"
                               class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-blue-700 border border-slate-200 bg-white hover:bg-slate-50 transition shadow-2xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                &larr; Sebelumnya
                            </a>
                        @endif

                        @if ($startPage > 1)
                            <a href="{{ $wantedAds->url(1) }}"
                               aria-label="Halaman 1"
                               class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center text-xs font-bold text-slate-700 border border-slate-200 sm:border-transparent bg-white sm:bg-transparent hover:bg-slate-100 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                1
                            </a>
                            @if ($startPage > 2)
                                <span class="px-1.5 text-xs font-bold text-slate-400" aria-hidden="true">&hellip;</span>
                            @endif
                        @endif

                        @for ($page = $startPage; $page <= $endPage; $page++)
                            <a href="{{ $wantedAds->url($page) }}"
                               aria-label="Halaman {{ $page }}"
                               {{ $currentPage === $page ? 'aria-current=page' : '' }}
                               class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {{ $currentPage === $page ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-700 border border-slate-200 sm:border-transparent bg-white sm:bg-transparent hover:bg-slate-100' }}">
                                {{ $page }}
                            </a>
                        @endfor

                        @if ($endPage < $lastPage)
                            @if ($endPage < $lastPage - 1)
                                <span class="px-1.5 text-xs font-bold text-slate-400" aria-hidden="true">&hellip;</span>
                            @endif
                            <a href="{{ $wantedAds->url($lastPage) }}"
                               aria-label="Halaman {{ $lastPage }}"
                               class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center text-xs font-bold text-slate-700 border border-slate-200 sm:border-transparent bg-white sm:bg-transparent hover:bg-slate-100 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                {{ $lastPage }}
                            </a>
                        @endif

                        @if ($wantedAds->hasMorePages())
                            <a href="{{ $wantedAds->nextPageUrl() }}"
                               class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-blue-700 border border-slate-200 bg-white hover:bg-slate-50 transition shadow-2xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                Berikutnya &rarr;
                            </a>
                        @else
                            <span class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-400 border border-slate-200 bg-slate-50 cursor-not-allowed select-none">
                                Berikutnya &rarr;
                            </span>
                        @endif
                    </div>
                </nav>
            @endif
        </section>

        <div x-show="offerModalOpen"
             x-cloak
             x-transition.opacity
             role="dialog"
             aria-modal="true"
             aria-labelledby="offerModalTitle"
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs p-0 sm:p-4"
             @keydown.escape.window="offerModalOpen = false">
            <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl relative max-h-[88dvh] overflow-y-auto border border-slate-200/80"
                 x-transition
                 @click.outside="offerModalOpen = false">

                <div class="w-10 h-1.5 bg-slate-200 rounded-full mx-auto mb-3 sm:hidden"></div>

                <button type="button"
                        @click="offerModalOpen = false"
                        aria-label="Tutup modal penawaran"
                        class="absolute right-4 top-4 w-11 h-11 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-full hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <div class="mb-4 sm:mb-5 pr-10">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 mb-2 border border-emerald-200/80">
                        <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                        <span>Obrolan Internal (Chat)</span>
                    </div>
                    <h3 id="offerModalTitle" class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Tawarkan Produk Dagangan ke Pembeli</h3>
                    <p class="text-xs text-slate-600 mt-1">
                        Pilih salah satu postingan jualan Anda untuk langsung disambungkan ke ruang obrolan pembeli.
                    </p>
                </div>

                <div class="space-y-4 sm:space-y-5">
                    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-100 mb-1" x-text="selectedAd.category"></span>
                                <h4 class="text-sm font-bold text-slate-900" x-text="selectedAd.title"></h4>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-[11px] text-slate-600 font-medium">Budget Maksimal</div>
                                <div class="text-xs sm:text-sm font-black text-emerald-700 tabular-nums">
                                    Rp <span x-text="selectedAd.formatted_budget"></span>
                                </div>
                            </div>
                        </div>

                        <div class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-200/70 space-y-1">
                            <div class="font-bold text-slate-800">Kriteria / Spesifikasi Dicari:</div>
                            <p class="text-slate-600 leading-relaxed" x-text="selectedAd.description"></p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between text-[11px] text-slate-600 gap-2 pt-0.5">
                            <div>
                                Calon Pembeli: <span class="font-bold text-slate-900" x-text="selectedAd.buyer_name"></span> (<span x-text="selectedAd.buyer_campus"></span>)
                            </div>
                            <div>
                                Area / Lokasi Kos: <span class="font-semibold text-slate-800" x-text="selectedAd.addresses"></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold text-slate-800">
                                Pilih Postingan Dagangan Anda <span class="text-rose-600">*</span>
                            </label>
                            <span class="text-[11px] font-bold text-emerald-700" x-text="myListings.length + ' Postingan Aktif'"></span>
                        </div>

                        <template x-if="myListings.length === 0">
                            <div class="rounded-2xl border border-dashed border-amber-300 bg-amber-50/70 p-5 text-center space-y-2.5">
                                <p class="text-xs text-amber-900 font-medium">
                                    Anda belum memiliki iklan barang yang berstatus <strong>Tersedia</strong> di katalog Anda.
                                </p>
                                <a href="{{ route('katalog.pasang') }}"
                                   class="min-h-[44px] inline-flex items-center justify-center gap-1.5 text-xs font-bold bg-amber-700 hover:bg-amber-800 text-white px-4 py-2.5 rounded-xl transition">
                                    <span>Pasang Iklan Barang di Katalog Sekarang</span>
                                </a>
                            </div>
                        </template>

                        <template x-if="myListings.length > 0">
                            <form :action="'/cari-barang/' + selectedAd.id + '/tawari'"
                                  method="POST"
                                  @submit="if (!selectedListingId || offerSubmitting) { $event.preventDefault(); return; } offerSubmitting = true;"
                                  class="space-y-4">
                                @csrf
                                <input type="hidden" name="listing_id" :value="selectedListingId">

                                <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                                    <template x-for="item in myListings" :key="item.id">
                                        <div @click="selectedListingId = item.id; chatUnavailable = false;"
                                             :class="selectedListingId === item.id 
                                                ? 'border-emerald-600 bg-emerald-50/50 ring-2 ring-emerald-500/20' 
                                                : 'border-slate-200 hover:border-slate-300 bg-white'"
                                             class="p-3 rounded-2xl border transition cursor-pointer flex items-center justify-between gap-3">
                                            
                                            <div class="flex items-center gap-3 min-w-0">
                                                <input type="radio" 
                                                       name="radio_listing_selector"
                                                       :value="item.id" 
                                                       :checked="selectedListingId === item.id"
                                                       class="w-4 h-4 text-emerald-700 border-slate-300 focus:ring-emerald-600 shrink-0">
                                                
                                                <template x-if="item.photo_url">
                                                    <img :src="item.photo_url" :alt="item.title" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                                </template>
                                                <template x-if="!item.photo_url">
                                                    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                                    </div>
                                                </template>

                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></div>
                                                    <div class="text-[11px] text-slate-600" x-text="item.category_name"></div>
                                                    <div class="text-xs font-black text-emerald-700 tabular-nums">
                                                        Rp <span x-text="item.formatted_price"></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-right shrink-0">
                                                <template x-if="item.price <= selectedAd.budget_max">
                                                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                                        Sesuai Budget
                                                    </span>
                                                </template>
                                                <template x-if="item.price > selectedAd.budget_max">
                                                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-900">
                                                        Di Atas Budget
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div>
                                    <label for="offer_note_wanted" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Catatan Penawaran Tambahan (Opsional):
                                    </label>
                                    <textarea id="offer_note_wanted"
                                              name="note"
                                              rows="2"
                                              maxlength="1000"
                                              x-model="offerNote"
                                              class="w-full p-3 text-base sm:text-sm rounded-xl border border-slate-200 bg-white text-slate-900 focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"></textarea>
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3">
                                    <button type="button" 
                                            @click="offerModalOpen = false" 
                                            class="min-h-[44px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 border border-slate-200 sm:border-transparent hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600">
                                        Batal
                                    </button>

                                    <button type="submit" 
                                            :disabled="!selectedListingId || offerSubmitting"
                                            :class="(!selectedListingId || offerSubmitting) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-emerald-700 hover:bg-emerald-800 shadow-md shadow-emerald-700/25 cursor-pointer'"
                                            class="min-h-[44px] inline-flex items-center justify-center gap-2 text-white font-bold text-xs sm:text-sm px-6 py-2.5 rounded-xl transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                        <span x-text="offerSubmitting ? 'Mengirim...' : 'Kirim Tawaran ke Chat Pembeli'">Kirim Tawaran ke Chat Pembeli</span>
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        @if ($isUserBuyer)
            <div x-show="createModalOpen"
                 x-cloak
                 x-transition.opacity
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="createWantedModalTitle"
                 class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs p-0 sm:p-4"
                 @keydown.escape.window="createModalOpen = false">
                <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-xl w-full p-5 sm:p-7 shadow-2xl relative max-h-[88dvh] overflow-y-auto border border-slate-200/80"
                     x-transition
                     @click.outside="createModalOpen = false">

                    <div class="w-10 h-1.5 bg-slate-200 rounded-full mx-auto mb-3 sm:hidden"></div>

                    <button type="button"
                            @click="createModalOpen = false"
                            aria-label="Tutup modal pasang kebutuhan"
                            class="absolute right-4 top-4 w-11 h-11 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-full hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <div class="mb-4 sm:mb-5 pr-10">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 mb-2 border border-blue-200/80">
                            <span>Wanted Ads Mahasiswa</span>
                        </div>
                        <h3 id="createWantedModalTitle" class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Pasang Iklan Kebutuhan Barang</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Tuliskan perlengkapan kos yang sedang kamu cari beserta batas budget maksimalmu.
                        </p>
                    </div>

                    <form action="{{ route('wanted-ads.store') }}" method="POST" @submit="try { localStorage.removeItem(draftKey); } catch (_) {}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="form_mode" value="create">

                        <div x-cloak x-show="draftRestored" class="px-3.5 py-2.5 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between gap-2 text-xs text-blue-900">
                            <span class="font-semibold">Draf isian dipulihkan otomatis.</span>
                            <button type="button" @click="clearWantedDraft()" class="px-2.5 py-1 rounded-lg bg-white border border-blue-200 text-blue-700 hover:bg-blue-100 font-bold cursor-pointer">
                                Reset Draf
                            </button>
                        </div>

                        <div>
                            <label for="title" class="block text-xs font-bold text-slate-800 mb-1.5">
                                Nama Barang yang Dicari <span class="text-rose-600">*</span>
                            </label>
                            <input type="text" 
                                   id="title" 
                                   name="title" 
                                   x-model="wantedTitle"
                                   required 
                                   maxlength="200" 
                                   placeholder="Contoh: Meja Belajar Lipat Kayu Minimalis"
                                   class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border {{ $errors->has('title') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300/80 bg-slate-50/70' }} text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                            @error('title')
                                <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="category_id" class="block text-xs font-bold text-slate-800 mb-1.5">
                                    Kategori <span class="text-rose-600">*</span>
                                </label>
                                <select id="category_id" 
                                        name="category_id" 
                                        x-model="wantedCategoryId"
                                        required 
                                        class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border {{ $errors->has('category_id') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300/80 bg-slate-50/70' }} text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                                    <option value="">Pilih Kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="budget_max" class="block text-xs font-bold text-slate-800 mb-1.5">
                                    Budget Maksimal <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500 pointer-events-none">Rp</span>
                                    <input type="number" 
                                           id="budget_max" 
                                           name="budget_max" 
                                           inputmode="numeric"
                                           x-model="wantedBudgetMax"
                                           required 
                                           min="1000" 
                                           step="1000" 
                                           placeholder="150000"
                                           class="w-full min-h-[44px] text-base sm:text-sm pl-10 pr-3.5 py-2.5 rounded-xl border {{ $errors->has('budget_max') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300/80 bg-slate-50/70' }} text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                                </div>
                                <span class="text-[11px] text-slate-600 mt-1 block">Wajib kelipatan bulat Rp 1.000</span>
                                @error('budget_max')
                                    <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="addresses" class="block text-xs font-bold text-slate-800 mb-1.5">
                                Area / Lokasi Kos Pertemuan <span class="text-rose-600">*</span>
                            </label>
                            <input type="text" 
                                   id="addresses" 
                                   name="addresses" 
                                   x-model="wantedAddresses"
                                   required 
                                   maxlength="255" 
                                   class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border {{ $errors->has('addresses') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300/80 bg-slate-50/70' }} text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition">
                            @error('addresses')
                                <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="description" class="block text-xs font-bold text-slate-800 mb-1.5">
                                Deskripsi Spesifikasi yang Diinginkan <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="description" 
                                      name="description" 
                                      rows="3" 
                                      required 
                                      x-model="wantedDescription"
                                      placeholder="Jelaskan kriteria barang, seperti warna, ukuran, kondisi minimal yang bisa diterima..."
                                      class="w-full text-base sm:text-sm px-3.5 py-2.5 rounded-xl border {{ $errors->has('description') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300/80 bg-slate-50/70' }} text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition"></textarea>
                            @error('description')
                                <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 pt-3 border-t border-slate-100">
                            <button type="button"
                                    @click="createModalOpen = false"
                                    class="min-h-[44px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 border border-slate-200 sm:border-transparent hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="min-h-[44px] px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm shadow-blue-600/20 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                Publikasikan Kebutuhan (Gratis)
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div x-show="editModalOpen" 
                 x-cloak 
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="editWantedModalTitle"
                 class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs p-0 sm:p-4"
                 @keydown.escape.window="editModalOpen = false">
                <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-xl w-full p-5 sm:p-8 shadow-2xl relative max-h-[88dvh] overflow-y-auto" 
                     @click.outside="editModalOpen = false">
                    
                    <div class="w-10 h-1.5 bg-slate-200 rounded-full mx-auto mb-3 sm:hidden"></div>

                    <button type="button" 
                            @click="editModalOpen = false" 
                            aria-label="Tutup modal edit kebutuhan"
                            class="absolute right-4 top-4 w-11 h-11 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-full hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <div class="mb-4 sm:mb-5 pr-10">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 mb-2 border border-blue-200/80">
                            <span>Perbarui Wanted Ad</span>
                        </div>
                        <h3 id="editWantedModalTitle" class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Edit Iklan Kebutuhan Barang</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Sesuaikan nama barang, anggaran maksimal, atau rincian spesifikasi kebutuhanmu.
                        </p>
                    </div>

                    <form :action="'/cari-barang/' + editingAdId" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_mode" value="edit">
                        <input type="hidden" name="editing_ad_id" :value="editingAdId">

                        <div>
                            <label for="edit_title" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nama Barang yang Dicari <span class="text-rose-600">*</span>
                            </label>
                            <input type="text" 
                                   id="edit_title" 
                                   name="title" 
                                   x-model="editTitle"
                                   required 
                                   maxlength="200" 
                                   class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            @if (old('form_mode') === 'edit')
                                @error('title')
                                    <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="edit_category_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Kategori <span class="text-rose-600">*</span>
                                </label>
                                <select id="edit_category_id" 
                                        name="category_id" 
                                        x-model="editCategoryId"
                                        required 
                                        class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Pilih Kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (old('form_mode') === 'edit')
                                    @error('category_id')
                                        <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="edit_budget_max" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Budget Maksimal (Rp) <span class="text-rose-600">*</span>
                                </label>
                                <input type="number" 
                                       id="edit_budget_max" 
                                       name="budget_max" 
                                       inputmode="numeric"
                                       x-model="editBudgetMax"
                                       required 
                                       min="1000" 
                                       step="1000" 
                                       class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                <span class="text-[11px] text-slate-600 mt-1 block">Wajib kelipatan bulat Rp 1.000</span>
                                @if (old('form_mode') === 'edit')
                                    @error('budget_max')
                                        <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="edit_addresses" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Area / Lokasi Kos Pertemuan <span class="text-rose-600">*</span>
                            </label>
                            <input type="text" 
                                   id="edit_addresses" 
                                   name="addresses" 
                                   x-model="editAddresses"
                                   required 
                                   maxlength="255" 
                                   class="w-full min-h-[44px] text-base sm:text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            @if (old('form_mode') === 'edit')
                                @error('addresses')
                                    <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="edit_description" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Deskripsi Spesifikasi yang Diinginkan <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="edit_description" 
                                      name="description" 
                                      rows="3" 
                                      required 
                                      x-model="editDescription"
                                      class="w-full text-base sm:text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"></textarea>
                            @if (old('form_mode') === 'edit')
                                @error('description')
                                    <p class="text-rose-600 font-semibold text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 pt-3 border-t border-slate-100">
                            <button type="button" 
                                    @click="editModalOpen = false" 
                                    class="min-h-[44px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 border border-slate-200 sm:border-transparent hover:bg-slate-100 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="min-h-[44px] px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/25 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <form x-ref="deleteWantedAdForm" method="POST" action="" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <div x-show="showDeleteModal"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             role="dialog"
             aria-modal="true"
             aria-labelledby="deleteWantedModalTitle"
             aria-describedby="deleteWantedModalDesc"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="closeDeleteModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" @click="closeDeleteModal()"></div>

            <div x-show="showDeleteModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-slate-200/80 w-full max-w-sm p-6 text-center space-y-4">

                <div class="mx-auto w-14 h-14 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center">
                    <svg class="w-7 h-7 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>

                <div class="space-y-2">
                    <h3 id="deleteWantedModalTitle" class="text-lg font-black text-slate-900 tracking-tight">
                        Hapus Postingan?
                    </h3>

                    <p x-show="deleteTitle"
                       class="text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-1.5 truncate"
                       x-text="deleteTitle"></p>

                    <p id="deleteWantedModalDesc" class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Apakah Anda yakin ingin menghapus postingan kebutuhan ini? Postingan yang dihapus tidak dapat ditampilkan kembali.
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 pt-2">
                    <button type="button"
                            @click="closeDeleteModal()"
                            :disabled="isDeleting"
                            :class="isDeleting ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-50 hover:border-slate-300 cursor-pointer'"
                            class="flex-1 min-h-[44px] py-2.5 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold text-xs sm:text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600">
                        Batal
                    </button>

                    <button type="button"
                            @click="confirmDelete()"
                            :disabled="isDeleting"
                            :class="isDeleting ? 'opacity-75 cursor-not-allowed bg-rose-600' : 'bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-500/20 cursor-pointer'"
                            class="flex-1 min-h-[44px] py-2.5 px-4 rounded-xl text-white font-bold text-xs sm:text-sm transition inline-flex items-center justify-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600">
                        <svg x-show="isDeleting" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="isDeleting ? 'Menghapus...' : 'Ya, Hapus'">Ya, Hapus</span>
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>
