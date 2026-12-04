<x-layouts.app>
    <x-slot:title>Barang Dagangan – Lungsur.in</x-slot:title>

    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-5 sm:py-8"
         x-data="{
             activeTab: '{{ $activeTab ?? 'dagangan' }}',
             showDeleteModal: false,
             deleteTitle: '',
             deleteAction: '',
             showOfferModal: false,
             offerWantedAdId: null,
             offerWantedTitle: '',
             offerBuyerName: '',
             offerSubmitting: false,
             showArchivedListings: false,
             showArchivedAuctions: false,
             openOfferModal(adId, adTitle, buyerName) {
                 this.offerWantedAdId = adId;
                 this.offerWantedTitle = adTitle;
                 this.offerBuyerName = buyerName;
                 this.offerSubmitting = false;
                 this.showOfferModal = true;
                 document.body.style.overflow = 'hidden';
             },
             closeOfferModal() {
                 this.showOfferModal = false;
                 document.body.style.overflow = '';
             },
             openDeleteModal(title, action) {
                 this.deleteTitle = title;
                 this.deleteAction = action;
                 this.showDeleteModal = true;
                 document.body.style.overflow = 'hidden';
             },
             closeDeleteModal() {
                 this.showDeleteModal = false;
                 document.body.style.overflow = '';
             },
             confirmDelete() {
                 document.getElementById('hidden-delete-form').action = this.deleteAction;
                 document.getElementById('hidden-delete-form').submit();
             }
         }">

        @if ($mode === 'seller')
            <div class="space-y-6 sm:space-y-8">

                {{-- HEADER HALAMAN --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 sm:pb-6 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 mb-1">
                            <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
                            <span>/</span>
                            <span class="text-slate-900 font-bold">Barang Dagangan Saya</span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                            Barang Dagangan Saya
                        </h1>

                        <p class="text-xs sm:text-sm text-slate-600 mt-1">
                            Kelola iklan, pantau sesi lelang, dan temukan peluang penjualan dari kebutuhan mahasiswa lain.
                        </p>
                    </div>

                    <a href="{{ route('katalog.pasang', ['from' => 'dagangan-saya']) }}"
                       class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-xs transition self-start sm:self-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Pasang Iklan Baru</span>
                    </a>
                </div>

                {{-- NAVIGASI 3 TAB --}}
                <div class="border-b border-slate-200">
                    <div class="flex items-center gap-1 overflow-x-auto no-scrollbar">
                        <a href="{{ route('dagangan.index', ['tab' => 'dagangan']) }}"
                           class="min-h-[48px] px-4 sm:px-5 py-3 border-b-2 text-xs sm:text-sm transition flex items-center gap-2 shrink-0 {{ ($activeTab ?? 'dagangan') === 'dagangan' ? 'border-blue-600 text-blue-700 font-black bg-blue-50/60 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50 font-bold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            <span>Barang Dagangan</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full {{ ($activeTab ?? 'dagangan') === 'dagangan' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $myListingsCount }}
                            </span>
                        </a>

                        <a href="{{ route('dagangan.index', ['tab' => 'lelang']) }}"
                           class="min-h-[48px] px-4 sm:px-5 py-3 border-b-2 text-xs sm:text-sm transition flex items-center gap-2 shrink-0 {{ ($activeTab ?? '') === 'lelang' ? 'border-blue-600 text-blue-700 font-black bg-blue-50/60 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50 font-bold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Lelang yang Saya Buka</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full {{ ($activeTab ?? '') === 'lelang' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $myAuctionsCount }}
                            </span>
                        </a>

                        <a href="{{ route('dagangan.index', ['tab' => 'peluang']) }}"
                           class="min-h-[48px] px-4 sm:px-5 py-3 border-b-2 text-xs sm:text-sm transition flex items-center gap-2 shrink-0 {{ ($activeTab ?? '') === 'peluang' ? 'border-blue-600 text-blue-700 font-black bg-blue-50/60 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50 font-bold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Peluang Wanted Ads</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full {{ ($activeTab ?? '') === 'peluang' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $wantedOpportunities->count() }}
                            </span>
                        </a>
                    </div>
                </div>

                {{-- PANEL 1: BARANG DAGANGAN --}}
                <div x-show="activeTab === 'dagangan'"
                     class="bg-white border border-slate-200/90 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-2xs space-y-5 sm:space-y-6">

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight">
                                    Kelola Barang Dagangan Saya
                                </h2>
                                <span class="text-xs font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-full">
                                    {{ $myListingsCount }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                                Daftar barang yang kamu iklankan di marketplace Lungsur.in.
                            </p>
                        </div>

                        <a href="{{ route('katalog.pasang', ['from' => 'dagangan-saya']) }}"
                           class="min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition self-start sm:self-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                            </svg>
                            Pasang Iklan Baru
                        </a>
                    </div>

                    @if ($myListings->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            @foreach ($myListings as $listing)
                                <div id="listing-{{ $listing->id }}"
                                     class="border border-slate-200/90 rounded-2xl overflow-hidden flex flex-col justify-between bg-white hover:border-blue-200 hover:shadow-md transition group scroll-mt-24">

                                    <div>
                                        <div class="aspect-[4/3] bg-slate-100 relative overflow-hidden">
                                            @if ($listing->images->count() > 0)
                                                @php
                                                    $firstImg = $listing->images->first();
                                                    $imgSrc = Str::startsWith($firstImg->image_url, ['http://', 'https://'])
                                                        ? $firstImg->image_url
                                                        : asset('storage/' . ltrim($firstImg->image_url, '/'));
                                                @endphp
                                                <img src="{{ $imgSrc }}"
                                                     alt="{{ $listing->title }}"
                                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-xs text-slate-500">
                                                    Belum ada foto
                                                </div>
                                            @endif

                                            <div class="absolute top-2.5 left-2.5">
                                                <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-full shadow-xs {{ $listing->status === 'available' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($listing->status === 'lelang' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                                    {{ $listing->status === 'available' ? 'Tersedia' : ($listing->status === 'lelang' ? 'Lelang' : 'Terjual') }}
                                                </span>
                                            </div>

                                            @if ($listing->isCurrentlyBoosted())
                                                <div class="absolute top-2.5 right-2.5">
                                                    <span class="bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-full shadow-xs">
                                                        Boost Aktif
                                                    </span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="p-3.5 sm:p-4 space-y-2">
                                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                                <span class="truncate">{{ $listing->category->name ?? 'Lainnya' }}</span>
                                                <span class="shrink-0">{{ $listing->created_at->diffForHumans() }}</span>
                                            </div>

                                            <h3 class="font-bold text-sm text-slate-900 line-clamp-1 group-hover:text-blue-600 transition">
                                                {{ $listing->title }}
                                            </h3>

                                            <p class="text-base font-black text-blue-700">
                                                Rp {{ number_format($listing->price, 0, ',', '.') }}
                                            </p>

                                            <div class="pt-2 space-y-2">
                                                @if ($listing->isCurrentlyBoosted())
                                                    <div class="text-[11px] font-bold text-amber-800 bg-amber-50 px-2.5 py-2 rounded-xl border border-amber-200/80 flex items-center justify-between gap-2">
                                                        <span>Boost aktif s.d.</span>
                                                        <span class="font-black text-amber-900">
                                                            {{ $listing->boosted_until ? $listing->boosted_until->translatedFormat('d M Y') : '30 Hari' }}
                                                        </span>
                                                    </div>
                                                @elseif ($listing->status === 'available')
                                                    <a href="{{ route('boost.create', $listing->id) }}"
                                                       class="min-h-[36px] w-full px-2.5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition flex items-center justify-center text-center">
                                                        Boost Iklan (Rp5.000 / 30 Hari)
                                                    </a>
                                                @endif

                                                @if ($listing->auction && $listing->auction->status === 'active')
                                                    <a href="{{ route('auctions.show', $listing->auction->id) }}"
                                                       class="min-h-[36px] w-full px-2.5 py-2 rounded-xl text-[11px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition flex items-center justify-between gap-2">
                                                        <span>Sesi Lelang Aktif</span>
                                                        <span>Lihat &rarr;</span>
                                                    </a>
                                                @elseif ($listing->status === 'available')
                                                    <a href="{{ route('auctions.payment.create', $listing->id) }}"
                                                       class="min-h-[36px] w-full px-2.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center text-center">
                                                        Buka Lelang (Rp5.000)
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-3 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
                                        @if ($listing->status === 'lelang' && $listing->auction)
                                            <a href="{{ route('auctions.show', $listing->auction->id) }}"
                                               class="min-h-[36px] flex-1 py-2 px-2 rounded-lg text-xs font-bold transition text-center bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200">
                                                Pantau Lelang &rarr;
                                            </a>
                                        @else
                                            <div class="flex-1 space-y-1.5">
                                                <form method="POST" action="{{ route('dashboard.listings.status', $listing->id) }}#listing-{{ $listing->id }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    @if ($listing->status === 'available')
                                                        <input type="hidden" name="status" value="sold">
                                                        <select name="buyer_id" required class="w-full mb-1.5 py-1.5 px-2 rounded-lg text-xs border border-slate-300 bg-white">
                                                            <option value="">Pilih pembeli</option>
                                                            @foreach ($buyers as $b)
                                                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="min-h-[34px] w-full py-1.5 px-2 rounded-lg text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition cursor-pointer">
                                                            Tandai Terjual
                                                        </button>
                                                    @elseif ($listing->status === 'sold')
                                                        <input type="hidden" name="status" value="available">
                                                        <button type="submit" class="min-h-[34px] w-full py-1.5 px-2 rounded-lg text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition cursor-pointer">
                                                            Jadikan Tersedia
                                                        </button>
                                                    @endif
                                                </form>
                                                @if (in_array($listing->status, ['available', 'sold'], true))
                                                    <form method="POST" action="{{ route('dashboard.listings.status', $listing->id) }}#listing-{{ $listing->id }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="archived">
                                                        <button type="submit" class="min-h-[34px] w-full py-1.5 px-2 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition cursor-pointer">
                                                            Arsipkan
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif

                                        <a href="{{ route('iklan.edit', $listing->id) }}"
                                           class="min-h-[36px] min-w-[36px] p-2 rounded-lg text-blue-700 hover:bg-blue-50 border border-blue-200 transition flex items-center justify-center"
                                           title="Edit Iklan">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>

                                        <button type="button"
                                                @click="openDeleteModal('{{ addslashes($listing->title) }}', '{{ route('dashboard.listings.destroy', $listing->id) }}')"
                                                class="min-h-[36px] min-w-[36px] p-2 rounded-lg text-rose-600 hover:bg-rose-50 border border-rose-200 transition cursor-pointer flex items-center justify-center"
                                                title="Hapus Iklan">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            {{ $myListings->links() }}
                        </div>
                    @else
                        <div class="bg-white border border-dashed border-slate-200 rounded-3xl p-8 sm:p-10 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-slate-900">Belum ada barang yang kamu iklankan</p>
                                <p class="text-xs text-slate-600 max-w-sm mx-auto">
                                    Mulai jual perabot kos, buku, atau barang yang sudah tidak terpakai ke sesama mahasiswa.
                                </p>
                            </div>
                            <a href="{{ route('katalog.pasang') }}"
                               class="min-h-[42px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition">
                                Pasang Iklan Pertamamu
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endif

                    @if (isset($archivedListings) && $archivedListings->count() > 0)
                        <div class="pt-4 border-t border-slate-200 space-y-4">
                            <button type="button"
                                    @click="showArchivedListings = !showArchivedListings"
                                    class="w-full flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-left transition cursor-pointer">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xs sm:text-sm font-black text-slate-800">Arsip Iklan Selesai</span>
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700">{{ $archivedListingsCount }}</span>
                                </div>
                                <span class="text-xs font-bold text-slate-600" x-text="showArchivedListings ? 'Sembunyikan' : 'Tampilkan'"></span>
                            </button>

                            <div x-show="showArchivedListings" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                @foreach ($archivedListings as $arch)
                                    <div class="border border-slate-200 rounded-2xl p-3.5 bg-slate-50/70 flex flex-col justify-between space-y-3">
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between text-[11px]">
                                                <span class="font-semibold text-slate-600">{{ $arch->category->name ?? 'Lainnya' }}</span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-slate-700 text-white">Diarsipkan</span>
                                            </div>
                                            <h3 class="font-bold text-sm text-slate-900 line-clamp-1">{{ $arch->title }}</h3>
                                            <p class="text-sm font-black text-slate-700">Rp {{ number_format($arch->price, 0, ',', '.') }}</p>
                                        </div>
                                        <div class="flex items-center gap-2 pt-2 border-t border-slate-200/80">
                                            <a href="{{ route('listings.show', $arch->id) }}" class="flex-1 py-1.5 px-3 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-center transition">
                                                Detail
                                            </a>
                                            @if (!$arch->auction || $arch->auction->status !== 'closed')
                                                <form method="POST" action="{{ route('dashboard.listings.status', $arch->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="available">
                                                    <button type="submit" class="py-1.5 px-3 rounded-xl text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition cursor-pointer">
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- PANEL 2: LELANG YANG SAYA BUKA --}}
                <div x-show="activeTab === 'lelang'"
                     class="bg-white border border-slate-200/90 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-2xs space-y-5 sm:space-y-6">

                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight">
                                    Sesi Lelang yang Saya Buka
                                </h2>
                                <span class="text-xs font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-full">
                                    {{ $myAuctionsCount }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                                Pantau sesi bidding dan penawar tertinggi dari barang yang kamu lelang.
                            </p>
                        </div>
                    </div>

                    @if ($myAuctions->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($myAuctions as $auctionListing)
                                @php $auc = $auctionListing->auction; @endphp

                                <div class="border border-slate-200/90 rounded-2xl p-4 sm:p-5 bg-white flex flex-col justify-between hover:border-blue-200 hover:shadow-md transition space-y-4">
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="text-slate-500 font-medium truncate">
                                                {{ $auctionListing->category->name ?? 'Lelang' }}
                                            </span>
                                            <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $auc->status === 'active' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                {{ $auc->status === 'active' ? 'Sedang Berjalan' : ($auc->status === 'pending_approval' ? 'Menunggu Admin' : 'Selesai') }}
                                            </span>
                                        </div>

                                        <h3 class="font-bold text-sm sm:text-base text-slate-900 line-clamp-2 min-h-[2.5rem]">
                                            {{ $auctionListing->title }}
                                        </h3>

                                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-3 text-xs">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-slate-600">Harga Awal</span>
                                                <span class="font-semibold text-slate-800 text-right">
                                                    Rp {{ number_format($auc->starting_price ?? $auctionListing->price, 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-slate-600">Tawaran Tertinggi</span>
                                                <span class="font-black text-emerald-700 text-right">
                                                    Rp {{ number_format($auc->highestBid?->bid_amount ?? $auc->starting_price ?? 0, 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <div class="border-t border-slate-200 pt-3 flex items-start justify-between gap-3">
                                                <span class="text-slate-600 shrink-0">Penawar Terdepan</span>
                                                <span class="font-bold text-slate-900 text-right">
                                                    {{ $auc->highestBid?->user?->name ?? 'Belum ada tawaran' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <a href="{{ route('auctions.show', $auc->id) }}"
                                       class="min-h-[42px] w-full py-2.5 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs text-center transition flex items-center justify-center gap-2">
                                        Pantau Ruang Lelang
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-dashed border-slate-200 rounded-3xl p-8 sm:p-10 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-slate-900">Kamu belum pernah membuka sesi lelang</p>
                                <p class="text-xs text-slate-600 max-w-sm mx-auto">
                                    Pilih salah satu barang daganganmu yang aktif untuk dibuka sesi lelang cepat.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if (isset($archivedAuctions) && $archivedAuctions->count() > 0)
                        <div class="pt-4 border-t border-slate-200 space-y-4">
                            <button type="button"
                                    @click="showArchivedAuctions = !showArchivedAuctions"
                                    class="w-full flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-left transition cursor-pointer">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xs sm:text-sm font-black text-slate-800">Arsip Lelang Selesai</span>
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700">{{ $archivedAuctionsCount }}</span>
                                </div>
                                <span class="text-xs font-bold text-slate-600" x-text="showArchivedAuctions ? 'Sembunyikan' : 'Tampilkan'"></span>
                            </button>

                            <div x-show="showArchivedAuctions" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach ($archivedAuctions as $archAucListing)
                                    @php $archAuc = $archAucListing->auction; @endphp
                                    <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70 flex flex-col justify-between space-y-3">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="text-slate-600 font-semibold">{{ $archAucListing->category->name ?? 'Lelang' }}</span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-slate-700 text-white">Selesai &amp; Diarsipkan</span>
                                            </div>
                                            <h3 class="font-bold text-sm text-slate-900 line-clamp-1">{{ $archAucListing->title }}</h3>
                                            <div class="p-3 rounded-xl bg-white border border-slate-200/80 space-y-1 text-xs">
                                                <div class="flex justify-between">
                                                    <span class="text-slate-600">Harga Akhir:</span>
                                                    <span class="font-black text-emerald-700">Rp {{ number_format($archAuc->highestBid?->bid_amount ?? $archAuc->starting_price ?? 0, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-slate-600">Pemenang:</span>
                                                    <span class="font-bold text-slate-900">{{ $archAuc->highestBid?->user?->name ?? 'Tidak ada penawar' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="{{ route('auctions.show', $archAuc->id) }}" class="w-full py-2 px-3 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 font-bold text-xs text-center transition">
                                            Lihat Hasil Lelang &rarr;
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- PANEL 3: PELUANG WANTED ADS --}}
                <div x-show="activeTab === 'peluang'"
                     class="bg-white border border-slate-200/90 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-2xs space-y-5 sm:space-y-6">

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight">
                                    Peluang Jual dari Wanted Ads
                                </h2>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    {{ $wantedOpportunities->count() }} Permintaan Aktif
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-2xl">
                                Temukan kebutuhan mahasiswa lain dan tawarkan barang daganganmu yang sesuai.
                            </p>
                        </div>
                    </div>

                    @if ($wantedOpportunities->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($wantedOpportunities as $wad)
                                <div class="border border-slate-200/90 rounded-2xl p-4 sm:p-5 bg-white flex flex-col justify-between hover:border-emerald-200 hover:shadow-md transition space-y-4">
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="text-slate-500 font-medium truncate">
                                                {{ $wad->category->name ?? 'Kebutuhan' }}
                                            </span>
                                            <span class="text-slate-500 shrink-0">
                                                {{ $wad->created_at->diffForHumans() }}
                                            </span>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-base text-slate-900 leading-snug">
                                                {{ $wad->title }}
                                            </h3>
                                            <p class="text-xs text-slate-600 mt-2 leading-relaxed line-clamp-3">
                                                {{ $wad->description }}
                                            </p>
                                        </div>

                                        <div class="rounded-xl bg-amber-50 border border-amber-200/80 p-3 space-y-1">
                                            <span class="text-[11px] text-amber-800 font-semibold block">
                                                Budget Maksimal
                                            </span>
                                            <span class="text-lg font-black text-amber-900">
                                                Rp {{ number_format($wad->budget_max, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-2 text-xs text-slate-600 pt-1">
                                            <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                </svg>
                                            </span>
                                            <span>
                                                Dicari oleh
                                                <strong class="text-slate-900">{{ $wad->user->name ?? 'Mahasiswa' }}</strong>
                                            </span>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="openOfferModal({{ $wad->id }}, '{{ addslashes($wad->title) }}', '{{ addslashes($wad->user->name ?? 'Mahasiswa') }}')"
                                            class="min-h-[44px] w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs text-center transition shadow-xs cursor-pointer flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                        Tawarkan Barang Saya
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-dashed border-slate-200 rounded-3xl p-8 sm:p-10 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-slate-900">Belum ada wanted ads baru</p>
                                <p class="text-xs text-slate-600 max-w-sm mx-auto">
                                    Cek kembali secara berkala saat mahasiswa memasang kebutuhan barang mereka.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        @endif

        {{-- HIDDEN DELETE FORM --}}
        <form id="hidden-delete-form" method="POST" action="" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        {{-- MODAL KONFIRMASI HAPUS --}}
        <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs" @click="closeDeleteModal()"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-sm p-6 text-center space-y-4">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center">
                    <svg class="w-7 h-7 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>

                <div class="space-y-1.5">
                    <h3 class="text-lg font-black text-slate-900">Hapus Iklan Ini?</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Kamu akan menghapus iklan
                        <span class="font-bold text-slate-900" x-text="'&quot;' + deleteTitle + '&quot;'"></span>.
                        Tindakan ini tidak bisa dibatalkan.
                    </p>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="button"
                            @click="closeDeleteModal()"
                            class="min-h-[42px] flex-1 py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button"
                            @click="confirmDelete()"
                            class="min-h-[42px] flex-1 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm transition shadow-xs cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

        {{-- MODAL TAWARKAN BARANG DAGANGAN --}}
        @if ($mode === 'seller')
            <div x-show="showOfferModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs" @click="closeOfferModal()"></div>

                <div class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-slate-100 w-full max-w-lg p-5 sm:p-7 space-y-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                                Peluang Wanted Ads
                            </span>
                            <h3 class="text-lg font-black text-slate-900 mt-1">
                                Tawarkan Barang Dagangan
                            </h3>
                            <p class="text-xs text-slate-600 mt-1">
                                Kirim penawaran barang kepada
                                <strong class="text-slate-900" x-text="offerBuyerName"></strong>.
                            </p>
                        </div>

                        <button type="button"
                                @click="closeOfferModal()"
                                class="min-w-[36px] min-h-[36px] p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 space-y-1">
                        <span class="text-xs text-slate-600 block">Kebutuhan yang dicari pembeli</span>
                        <strong class="text-sm text-slate-900 block font-bold" x-text="offerWantedTitle"></strong>
                    </div>

                    @if ($myActiveListings->count() > 0)
                        <form :action="'/cari-barang/' + offerWantedAdId + '/tawari'" method="POST" @submit="offerSubmitting = true" class="space-y-4">
                            @csrf

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Pilih Barang Dagangan Anda yang Sesuai
                                </label>
                                <select name="listing_id"
                                        required
                                        class="w-full min-h-[44px] py-2.5 px-3 text-xs sm:text-sm rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-100">
                                    <option value="">-- Pilih Barang Dagangan Aktif --</option>
                                    @foreach ($myActiveListings as $actListing)
                                        <option value="{{ $actListing->id }}">
                                            {{ $actListing->title }} — Rp {{ number_format($actListing->price, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Catatan Penawaran Tambahan (Opsional)
                                </label>
                                <textarea name="note" rows="3" class="w-full p-3 text-xs sm:text-sm rounded-xl border border-slate-200 bg-white text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-100"></textarea>
                            </div>

                            <div class="flex items-center gap-3 pt-2">
                                <button type="button"
                                        @click="closeOfferModal()"
                                        class="min-h-[44px] flex-1 py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs sm:text-sm transition cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" :disabled="offerSubmitting" class="min-h-[44px] flex-1 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-bold text-xs sm:text-sm transition shadow-md shadow-emerald-500/20 cursor-pointer">
                                    <span x-text="offerSubmitting ? 'Mengirim...' : 'Kirim Penawaran ke Chat'"></span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="rounded-2xl border border-dashed border-amber-200 bg-amber-50/60 p-5 text-center space-y-3">
                            <p class="text-xs font-bold text-amber-900">
                                Anda belum memiliki barang dagangan aktif yang tersedia.
                            </p>
                            <p class="text-xs text-amber-800">
                                Pasang iklan barang Anda di katalog terlebih dahulu agar dapat ditawarkan ke pembeli.
                            </p>
                            <a href="{{ route('katalog.pasang') }}"
                               class="min-h-[40px] inline-flex items-center justify-center py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition">
                                + Pasang Iklan Sekarang
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>
</x-layouts.app>
