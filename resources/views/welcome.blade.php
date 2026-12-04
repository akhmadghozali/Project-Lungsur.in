<x-layouts.app>
    <x-slot:title>
        {{ request()->is('katalog*') ? 'Katalog Iklan Mahasiswa - Lungsur.in' : 'Lungsur.in - Platform Iklan & Lelang Komunitas Mahasiswa Malang' }}
    </x-slot:title>

    @if ($isCatalog ?? request()->is('katalog*'))
        @include('katalog.partials.catalog-page')
    @else
        <div class="space-y-10 sm:space-y-16"
             x-data="{
                 mobileSingleCol: false
             }">

            <section class="bg-white rounded-3xl sm:rounded-[2.5rem] border border-slate-200 p-5 sm:p-10 lg:p-12 relative overflow-hidden shadow-lg shadow-slate-200/50 text-center text-slate-900">
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-blue-50/70 via-white to-white pointer-events-none"></div>
                <div class="relative z-10 max-w-5xl mx-auto space-y-5 sm:space-y-7">

                    <div class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 rounded-full text-xs font-bold bg-[#FFEE58] text-slate-950 shadow-2xs mx-auto">
                        <svg class="w-3.5 h-3.5 text-slate-950 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Komunitas Jual Beli Mahasiswa Malang</span>
                    </div>

                    <h1 class="text-2xl sm:text-5xl lg:text-6xl font-black text-slate-900 tracking-tight leading-[1.2] sm:leading-[1.15] max-w-4xl mx-auto">
                        Pasang Iklan, <span class="inline-block bg-[#c2410c] text-white px-2.5 sm:px-4 py-0.5 sm:py-1 rounded-xl sm:rounded-2xl font-black shadow-sm mx-0.5 sm:mx-1 align-middle">Wanted Ads</span>, dan Lelang Barang Mahasiswa
                    </h1>

                    <p class="text-xs sm:text-base text-slate-700 leading-relaxed max-w-2xl mx-auto font-normal">
                        Pasang iklan barang kos yang mau kamu lungsurkan, umumkan barang yang sedang dicari, atau ikuti lelang terbuka. Negosiasi di ruang chat dan COD langsung sesama mahasiswa Malang.
                    </p>

                    <form action="{{ Route::has('listings.index') ? route('listings.index') : url('/katalog') }}" method="GET" class="max-w-xl mx-auto w-full pt-1">
                        <div class="bg-slate-50 p-1.5 sm:p-2 pl-3.5 sm:pl-5 rounded-2xl sm:rounded-full border border-slate-300 shadow-inner flex items-center justify-between gap-2 focus-within:bg-white focus-within:border-blue-600 focus-within:ring-2 focus-within:ring-blue-100 transition">
                            <div class="flex items-center gap-2.5 sm:gap-3 w-full min-w-0">
                                <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text"
                                       name="q"
                                       placeholder="Cari kasur, meja belajar, buku, elektronik..."
                                       class="w-full min-h-[40px] text-base sm:text-sm text-slate-900 placeholder-slate-500 focus:outline-none bg-transparent">
                            </div>
                            <button type="submit"
                                    class="min-h-[44px] shrink-0 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm px-5 sm:px-6 py-2.5 rounded-xl sm:rounded-full shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <span>Cari</span>
                            </button>
                        </div>
                    </form>

                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2 sm:gap-3 text-xs font-semibold text-slate-800">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-200/80">
                            <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span>Verifikasi Email Kampus &amp; KTM</span>
                        </div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-200/80">
                            <span class="w-4 h-4 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                            </span>
                            <span>Katalog, Wanted Ads &amp; Lelang</span>
                        </div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-200/80">
                            <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-900 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </span>
                            <span>Nego Chat &amp; COD Langsung</span>
                        </div>
                    </div>

                    @php
                        $ropeCategories = [
                            [
                                'name' => 'Kasur & Tidur',
                                'slug' => 'kasur-dan-perlengkapan-tidur',
                                'bg' => '#FFE7A3',
                                'border' => '#E8C66D',
                                'duration' => '3.9s',
                                'delay' => '0s',
                                'svg' => '<rect x="18" y="64" width="84" height="22" rx="6" fill="#2563eb"/><rect x="22" y="54" width="32" height="14" rx="6" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5"/><rect x="54" y="56" width="44" height="12" rx="4" fill="#60a5fa"/><rect x="18" y="42" width="10" height="48" rx="3" fill="#92400e"/><rect x="92" y="58" width="10" height="32" rx="3" fill="#92400e"/><rect x="22" y="86" width="6" height="8" rx="2" fill="#78350f"/><rect x="92" y="86" width="6" height="8" rx="2" fill="#78350f"/>',
                            ],
                            [
                                'name' => 'Elektronik',
                                'slug' => 'elektronik',
                                'bg' => '#C2D7EA',
                                'border' => '#4D6882',
                                'duration' => '4.4s',
                                'delay' => '-1.1s',
                                'svg' => '<rect x="25" y="32" width="70" height="46" rx="4" fill="#334155" stroke="#475569" stroke-width="2"/><rect x="29" y="36" width="62" height="38" rx="2" fill="#090d16"/><path d="M44 51L37 55L44 59" stroke="#38bdf8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><line x1="56" y1="49" x2="64" y2="61" stroke="#38bdf8" stroke-width="2.5" stroke-linecap="round"/><path d="M76 51L83 55L76 59" stroke="#38bdf8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 80C16 78.5 17.5 77 19 77H101C102.5 77 104 78.5 104 80L100 84C99.5 85 98 85.5 96 85.5H24C22 85.5 20.5 85 20 84L16 80Z" fill="#475569" stroke="#334155" stroke-width="1.5"/><rect x="52" y="78" width="16" height="2" rx="1" fill="#1e293b"/>',
                            ],
                            [
                                'name' => 'Meja & Kursi',
                                'slug' => 'meja-dan-kursi',
                                'bg' => '#C7D9B7',
                                'border' => '#526447',
                                'duration' => '4.1s',
                                'delay' => '-2.0s',
                                'svg' => '<rect x="20" y="46" width="80" height="10" rx="3" fill="#b45309"/><rect x="26" y="56" width="7" height="36" rx="2" fill="#92400e"/><rect x="87" y="56" width="7" height="36" rx="2" fill="#92400e"/><rect x="36" y="56" width="32" height="14" rx="2" fill="#d97706"/><rect x="48" y="61" width="8" height="3" rx="1.5" fill="#fef3c7"/><rect x="34" y="34" width="24" height="12" rx="2" fill="#2563eb"/>',
                            ],
                            [
                                'name' => 'Buku & Belajar',
                                'slug' => 'perlengkapan-belajar',
                                'bg' => '#E9DDF8',
                                'border' => '#A58BBE',
                                'duration' => '3.7s',
                                'delay' => '-0.5s',
                                'svg' => '<rect x="70" y="37" width="14" height="15" rx="3" fill="#f8fafc"/><path d="M84 41C87 41 89 43 89 45C89 47 87 49 84 49" stroke="#f8fafc" stroke-width="2.5" fill="none"/><path d="M74 31C73 33 75 34 74 36" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round"/><path d="M78 31C77 33 79 34 78 36" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round"/><rect x="30" y="52" width="60" height="9" rx="2.5" fill="#06b6d4"/><rect x="84" y="53.5" width="4" height="6" fill="#f8fafc"/><rect x="25" y="62" width="70" height="10" rx="2.5" fill="#eab308"/><rect x="88" y="63.5" width="5" height="7" fill="#f8fafc"/><rect x="22" y="73" width="76" height="11" rx="3" fill="#ea580c"/><rect x="91" y="74.5" width="5" height="8" fill="#f8fafc"/><line x1="28" y1="78.5" x2="88" y2="78.5" stroke="#c2410c" stroke-width="1.5"/>',
                            ],
                            [
                                'name' => 'Lemari & Rak',
                                'slug' => 'lemari-dan-penyimpanan',
                                'bg' => '#F2C6C6',
                                'border' => '#875858',
                                'duration' => '4.3s',
                                'delay' => '-2.7s',
                                'svg' => '<rect x="30" y="28" width="60" height="64" rx="6" fill="#ea580c"/><line x1="60" y1="28" x2="60" y2="76" stroke="#9a3412" stroke-width="2"/><line x1="30" y1="76" x2="90" y2="76" stroke="#9a3412" stroke-width="2"/><circle cx="53" cy="54" r="2.5" fill="#fef3c7"/><circle cx="67" cy="54" r="2.5" fill="#fef3c7"/><rect x="52" y="82" width="16" height="3" rx="1.5" fill="#fef3c7"/>',
                            ],
                            [
                                'name' => 'Alat Masak',
                                'slug' => 'peralatan-dapur',
                                'bg' => '#FDE6C4',
                                'border' => '#D9A760',
                                'duration' => '4.0s',
                                'delay' => '-1.4s',
                                'svg' => '<rect x="32" y="44" width="56" height="44" rx="10" fill="#f8fafc" stroke="#94a3b8" stroke-width="2"/><path d="M36 44C38 34 46 30 60 30C74 30 82 34 84 44H36Z" fill="#ef4444"/><rect x="52" y="25" width="16" height="6" rx="3" fill="#475569"/><circle cx="60" cy="68" r="7" fill="#cbd5e1"/><circle cx="60" cy="68" r="3" fill="#ef4444"/><rect x="24" y="54" width="8" height="12" rx="3" fill="#475569"/><rect x="88" y="54" width="8" height="12" rx="3" fill="#475569"/>',
                            ],
                            [
                                'name' => 'Dekorasi Kamar',
                                'slug' => 'dekorasi-kamar',
                                'bg' => '#D6ECFA',
                                'border' => '#72A7C9',
                                'duration' => '4.5s',
                                'delay' => '-3.1s',
                                'svg' => '<path d="M40 56L48 30H72L80 56H40Z" fill="#facc15" stroke="#ca8a04" stroke-width="2"/><rect x="57" y="56" width="6" height="26" fill="#475569"/><ellipse cx="60" cy="84" rx="18" ry="5" fill="#334155"/><line x1="68" y1="56" x2="68" y2="66" stroke="#64748b" stroke-width="1.5"/><circle cx="68" cy="68" r="2.5" fill="#f59e0b"/>',
                            ],
                            [
                                'name' => 'Lainnya',
                                'slug' => 'lain-lain',
                                'bg' => '#E2E8F0',
                                'border' => '#94A3B8',
                                'duration' => '3.8s',
                                'delay' => '-1.8s',
                                'svg' => '<path d="M52 35C52 31 55 28 60 28C65 28 68 31 68 35" stroke="#c2410c" stroke-width="3" fill="none" stroke-linecap="round"/><rect x="34" y="35" width="52" height="58" rx="14" fill="#f97316"/><path d="M42 46C42 41 46 38 60 38C74 38 78 41 78 46" stroke="#ea580c" stroke-width="2" fill="none"/><rect x="42" y="58" width="36" height="28" rx="8" fill="#facc15"/><line x1="48" y1="64" x2="72" y2="64" stroke="#d97706" stroke-width="2" stroke-linecap="round"/><rect x="30" y="54" width="4" height="20" rx="2" fill="#c2410c"/><rect x="86" y="54" width="4" height="20" rx="2" fill="#c2410c"/>',
                            ],
                        ];
                    @endphp

                    <div class="relative w-full pt-5 sm:pt-8"
                         x-data="{
                             total: {{ count($ropeCategories) }},
                             currentIndex: 0,
                             stepPx: 164,
                             animate: true,
                             isSliding: false,
                             paused: false,
                             timer: null,
                             resumeTimeout: null,
                             touchStartX: 0,
                             touchStartY: 0,
                             dragOffset: 0,
                             dragging: false,

                             init() {
                                 this.$nextTick(() => this.measureStep());
                                 const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                                 if (!reduced) {
                                     this.startAutoplay();
                                 }
                             },

                             measureStep() {
                                 const track = this.$refs.ropeTrack;
                                 if (!track) return;
                                 const items = track.querySelectorAll('[data-rope-item]');
                                 if (items.length >= 2) {
                                     const diff = items[1].offsetLeft - items[0].offsetLeft;
                                     if (diff > 0) this.stepPx = diff;
                                 }
                             },

                             get trackStyle() {
                                 const x = -(this.currentIndex * this.stepPx) + this.dragOffset;
                                 const transition = this.animate
                                     ? 'transform 820ms cubic-bezier(0.22, 1, 0.36, 1)'
                                     : 'none';
                                 return `transform: translate3d(${x}px, 0, 0); transition: ${transition};`;
                             },

                             startAutoplay() {
                                 if (this.timer) clearInterval(this.timer);
                                 this.timer = setInterval(() => {
                                     if (this.paused || this.dragging || document.hidden) return;
                                     this.next();
                                 }, 2800);
                             },

                             pauseAutoplay() {
                                 this.paused = true;
                                 if (this.resumeTimeout) clearTimeout(this.resumeTimeout);
                             },

                             resumeAutoplay(delay = 0) {
                                 if (this.resumeTimeout) clearTimeout(this.resumeTimeout);
                                 if (delay > 0) {
                                     this.resumeTimeout = setTimeout(() => { this.paused = false; }, delay);
                                 } else {
                                     this.paused = false;
                                 }
                             },

                             next() {
                                 if (this.isSliding) return;
                                 this.isSliding = true;
                                 this.animate = true;
                                 this.dragOffset = 0;
                                 this.currentIndex += 1;
                                 setTimeout(() => {
                                     if (this.currentIndex >= this.total) {
                                         this.animate = false;
                                         this.currentIndex = 0;
                                         requestAnimationFrame(() => {
                                             requestAnimationFrame(() => {
                                                 this.isSliding = false;
                                             });
                                         });
                                     } else {
                                         this.isSliding = false;
                                     }
                                 }, 840);
                             },

                             prev() {
                                 if (this.isSliding) return;
                                 this.isSliding = true;
                                 this.dragOffset = 0;
                                 if (this.currentIndex <= 0) {
                                     this.animate = false;
                                     this.currentIndex = this.total;
                                     requestAnimationFrame(() => {
                                         requestAnimationFrame(() => {
                                             this.animate = true;
                                             this.currentIndex = this.total - 1;
                                             setTimeout(() => { this.isSliding = false; }, 840);
                                         });
                                     });
                                 } else {
                                     this.animate = true;
                                     this.currentIndex -= 1;
                                     setTimeout(() => { this.isSliding = false; }, 840);
                                 }
                             },

                             goTo(idx) {
                                 if (this.isSliding) return;
                                 this.pauseAutoplay();
                                 this.animate = true;
                                 this.dragOffset = 0;
                                 this.currentIndex = idx;
                                 this.resumeAutoplay(3200);
                             },

                             scrollRope(dir) {
                                 this.pauseAutoplay();
                                 if (dir > 0) {
                                     this.next();
                                 } else {
                                     this.prev();
                                 }
                                 this.resumeAutoplay(3500);
                             },

                             onTouchStart(e) {
                                 if (!e.touches || !e.touches.length) return;
                                 this.pauseAutoplay();
                                 this.touchStartX = e.touches[0].clientX;
                                 this.touchStartY = e.touches[0].clientY;
                                 this.dragging = true;
                                 this.animate = false;
                                 this.dragOffset = 0;
                             },

                             onTouchMove(e) {
                                 if (!this.dragging || !e.touches || !e.touches.length) return;
                                 const dx = e.touches[0].clientX - this.touchStartX;
                                 const dy = e.touches[0].clientY - this.touchStartY;
                                 if (Math.abs(dx) > Math.abs(dy)) {
                                     this.dragOffset = dx;
                                 }
                             },

                             onTouchEnd() {
                                 if (!this.dragging) return;
                                 this.dragging = false;
                                 const delta = this.dragOffset;
                                 this.dragOffset = 0;
                                 if (delta < -42) {
                                     this.next();
                                 } else if (delta > 42) {
                                     this.prev();
                                 } else {
                                     this.animate = true;
                                 }
                                 this.resumeAutoplay(3200);
                             }
                         }"
                         @resize.window.debounce.150ms="measureStep()"
                         @mouseenter="pauseAutoplay()"
                         @mouseleave="resumeAutoplay()"
                         @focusin="pauseAutoplay()"
                         @focusout="resumeAutoplay()">
                        <div class="relative z-20 text-center mb-6 sm:mb-8">
                            <div class="inline-block bg-[#FFF5B8] text-[#5C4825] font-black text-xs sm:text-base px-5 sm:px-9 py-2.5 sm:py-3.5 rounded-xl sm:rounded-2xl shadow-sm border border-[#F0D77A]">
                                Lungsurkan Barang, Temukan Kebutuhan!
                            </div>
                        </div>

                        <div class="relative">
                            <div class="absolute top-3 sm:top-4 left-2 right-2 h-12 pointer-events-none z-10">
                                <svg class="w-full h-full" viewBox="0 0 1000 70" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M5 10 Q500 58 995 10" stroke="#92400e" stroke-width="10" opacity=".14" fill="none" stroke-linecap="round"/>
                                    <path d="M5 7 Q500 55 995 7" stroke="#a87943" stroke-width="6" fill="none" stroke-linecap="round"/>
                                    <path d="M5 6 Q500 54 995 6" stroke="#e6c18b" stroke-width="2" stroke-dasharray="5 4" fill="none" stroke-linecap="round"/>
                                    <path d="M5 4 Q500 52 995 4" stroke="#f5deb3" stroke-width="1.5" opacity=".9" fill="none"/>
                                </svg>
                            </div>

                            <div class="clothesline-viewport overflow-hidden relative z-20 py-2"
                                 @touchstart.passive="onTouchStart($event)"
                                 @touchmove.passive="onTouchMove($event)"
                                 @touchend.passive="onTouchEnd()">
                                <div x-ref="ropeTrack"
                                     :style="trackStyle"
                                     class="clothesline-track flex items-end gap-3 sm:gap-4 lg:gap-5 px-3 sm:px-4 pb-5 pt-1">
                                    @for ($pass = 0; $pass < 2; $pass++)
                                        @foreach ($ropeCategories as $cat)
                                            <a href="{{ Route::has('listings.index') ? route('listings.index', ['category' => $cat['slug']]) : url('/katalog?category=' . $cat['slug']) }}"
                                               data-rope-item
                                               @if ($pass === 1) aria-hidden="true" tabindex="-1" @endif
                                               class="shrink-0 group focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 rounded-2xl select-none">
                                                <div class="clothesline-sway flex flex-col items-center"
                                                     style="--sway-duration: {{ $cat['duration'] }}; --sway-delay: {{ $cat['delay'] }};">
                                                    <div class="w-3.5 h-7 sm:w-4 sm:h-7 bg-[#d59850] border border-[#a26829] rounded-xs mx-auto -mb-3 sm:-mb-3.5 relative z-30 shadow-2xs flex flex-col items-center justify-center">
                                                        <div class="w-full h-1 bg-[#8c521b] opacity-80"></div>
                                                    </div>
                                                    <div style="background-color: {{ $cat['bg'] }}; border-color: {{ $cat['border'] }}99;"
                                                         class="mt-3 w-36 sm:w-44 lg:w-48 h-44 sm:h-56 lg:h-60 rounded-2xl sm:rounded-3xl border p-3 sm:p-4 flex flex-col items-center justify-between shadow-md transition-transform duration-300 ease-out group-hover:-translate-y-1.5">
                                                        <svg class="w-20 h-20 sm:w-28 sm:h-28 my-auto" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                                            {!! $cat['svg'] !!}
                                                        </svg>
                                                        <span class="text-xs font-extrabold text-slate-900 bg-white/90 px-2.5 py-0.5 rounded-lg">
                                                            {{ $cat['name'] }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </a>
                                        @endforeach
                                    @endfor
                                </div>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                                <button type="button"
                                        @click="scrollRope(-1)"
                                        class="min-w-[44px] min-h-[44px] rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 flex items-center justify-center shadow-2xs cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                        aria-label="Geser kategori ke kiri">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/></svg>
                                </button>

                                <div class="flex items-center gap-1.5 px-1" role="tablist" aria-label="Pilih kategori">
                                    @foreach ($ropeCategories as $dotIdx => $dotCat)
                                        <button type="button"
                                                @click="goTo({{ $dotIdx }})"
                                                aria-label="Tampilkan kategori {{ $dotCat['name'] }}"
                                                :class="(currentIndex % total) === {{ $dotIdx }} ? 'w-5 bg-blue-600' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                                                class="h-2 rounded-full transition-all duration-300 cursor-pointer"></button>
                                    @endforeach
                                </div>

                                <button type="button"
                                        @click="scrollRope(1)"
                                        class="min-w-[44px] min-h-[44px] rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 flex items-center justify-center shadow-2xs cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                        aria-label="Geser kategori ke kanan">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                                </button>

                                <a href="{{ Route::has('listings.index') ? route('listings.index') : url('/katalog') }}"
                                   class="min-h-[44px] px-3 inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:text-blue-800 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <span>Semua Kategori</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            @if ($spotlight)
                @php
                    $spotlightListing = $spotlight->listing;
                    $spotlightRemaining = $spotlight->timeRemainingSeconds();
                @endphp

                <section class="space-y-4 sm:space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-100 text-blue-700 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-lg sm:text-xl font-black tracking-tight text-slate-900">
                                    Spotlight Lelang Unggulan
                                </h2>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    Barang lelang yang sedang ramai diminati mahasiswa.
                                </p>
                            </div>
                        </div>

                        <a
                            href="{{ route('auctions.index') }}"
                            class="min-h-[44px] px-2 inline-flex items-center shrink-0 text-xs font-bold text-blue-700 transition hover:text-blue-800 sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 rounded-xl"
                        >
                            <span>Lihat Semua</span>
                            <span aria-hidden="true" class="ml-1">&rarr;</span>
                        </a>
                    </div>

                    <article class="grid overflow-hidden rounded-2xl border border-blue-200/80 bg-white shadow-xs lg:grid-cols-[0.9fr_1.1fr]">
                        <a
                            href="{{ route('auctions.show', $spotlight->id) }}"
                            class="group relative block aspect-[4/3] overflow-hidden bg-slate-100 lg:aspect-auto lg:min-h-[320px]"
                        >
                            @if ($spotlightListing?->photo_url)
                                <img
                                    src="{{ $spotlightListing->photo_url }}"
                                    alt="{{ $spotlightListing->title }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                >
                            @else
                                <div class="flex h-full min-h-56 items-center justify-center text-sm text-slate-600">
                                    Belum ada foto
                                </div>
                            @endif

                            <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <span>LELANG AKTIF</span>
                            </span>

                            <span class="absolute bottom-3 left-3 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-800 shadow-2xs">
                                {{ (int) ($spotlight->unique_bidders_count ?? 0) }} penawar berbeda
                            </span>
                        </a>

                        <div class="flex flex-col justify-center p-5 sm:p-7">
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    {{ $spotlightListing?->category?->name ?? 'Perlengkapan Kos' }}
                                </span>

                                <span
                                    data-home-auction-status
                                    class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 border border-emerald-200"
                                >
                                    Sedang Berlangsung
                                </span>
                            </div>

                            <h3 class="text-lg sm:text-2xl font-black leading-snug text-slate-900">
                                {{ $spotlightListing?->title ?? 'Barang lelang' }}
                            </h3>

                            <p class="mt-2 line-clamp-3 text-xs sm:text-sm leading-relaxed text-slate-600">
                                {{ $spotlightListing?->description ?? 'Lihat detail barang dan ajukan penawaran selama lelang berlangsung.' }}
                            </p>

                            <div class="my-4 sm:my-5 grid grid-cols-2 gap-3 border-y border-slate-100 py-4">
                                <div>
                                    <p class="text-xs font-medium text-slate-600">
                                        Harga tertinggi
                                    </p>

                                    <p class="mt-1 text-lg sm:text-xl font-black text-blue-700">
                                        Rp {{ number_format($spotlight->currentPrice(), 0, ',', '.') }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-600">
                                        {{ $spotlight->bids()->count() }} penawaran masuk
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-bold text-rose-700 inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Sisa waktu</span>
                                    </p>

                                    <div
                                        data-home-auction-countdown
                                        data-remaining-seconds="{{ $spotlightRemaining }}"
                                        class="mt-1 text-base sm:text-lg font-black tabular-nums text-slate-900"
                                    >
                                        <span data-home-countdown-text>
                                            Memuat waktu...
                                        </span>
                                    </div>

                                    <p class="mt-1 text-xs text-slate-600">
                                        Sebelum lelang ditutup
                                    </p>
                                </div>
                            </div>

                            <a
                                href="{{ route('auctions.show', $spotlight->id) }}"
                                class="min-h-[44px] inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                            >
                                <span>Lihat &amp; Ikut Lelang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </article>
                </section>
            @endif

            <section class="bg-gradient-to-r from-blue-50 via-sky-50 to-blue-50/80 rounded-3xl border border-blue-200/80 p-5 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-5 sm:gap-6 shadow-2xs">
                <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 text-left">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.684A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.316z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-xl font-black text-slate-900 tracking-tight">Ada Barang Kos yang Tidak Terpakai?</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">Pasang iklan gratis sekarang, atau gunakan fitur Boost Rp5.000 agar iklanmu tampil di posisi teratas.</p>
                    </div>
                </div>

                <div class="shrink-0 w-full md:w-auto">
                    @if (auth()->check() && !auth()->user()->isSeller())
                        <form method="POST" action="{{ route('user.switch_mode') }}">
                            @csrf
                            <input type="hidden" name="mode" value="seller">
                            <button type="submit"
                                    class="min-h-[46px] inline-flex w-full md:w-auto items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold px-6 sm:px-7 py-3.5 rounded-2xl shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                    title="Beralih ke Mode Penjual untuk pasang iklan">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                </svg>
                                <span>Ganti Mode Penjual untuk Jual</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ Route::has('listings.create') ? route('listings.create') : url('/katalog/pasang') }}"
                           class="min-h-[46px] inline-flex w-full md:w-auto items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-6 sm:px-7 py-3.5 rounded-2xl shadow-xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>Pasang Iklan</span>
                        </a>
                    @endif
                </div>
            </section>

            <section class="space-y-5 sm:space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            @if (!($isCatalog ?? false) && empty($search))
                                <div class="w-6 h-6 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center text-xs shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                </div>
                                <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                                    Iklan Unggulan Pilihan
                                </h2>
                            @else
                                <div class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold shrink-0">
                                    @if (!empty($search))
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    @endif
                                </div>
                                <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                                    @if (!empty($search))
                                        Hasil Pencarian
                                    @elseif ($isCatalog ?? false)
                                        Jelajahi Iklan Mahasiswa
                                    @else
                                        Katalog Produk Mahasiswa
                                    @endif
                                </h2>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1">
                            @if (!empty($search))
                                Menampilkan barang yang cocok dengan kata kunci "{{ $search }}".
                            @elseif (!($isCatalog ?? false))
                                Menampilkan produk pilihan mahasiswa yang sedang aktif di-boost.
                                <a href="{{ Route::has('listings.index') ? route('listings.index') : url('/katalog') }}" class="font-bold text-blue-700 hover:underline ml-1">
                                    Lihat semua di Katalog &rarr;
                                </a>
                            @else
                                Iklan Boost tampil di urutan atas, disusul iklan gratis terbaru dari mahasiswa Malang.
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <div class="flex items-center gap-1.5">
                            <div class="relative" id="sort-dropdown">
                                <button
                                    type="button"
                                    id="sort-button"
                                    class="min-h-[44px] sm:min-h-[38px] appearance-none bg-white border border-slate-300 text-slate-800 text-xs font-bold rounded-xl pl-3.5 pr-8 py-2 focus:outline-none focus:border-blue-600 cursor-pointer shadow-2xs relative"
                                >
                                    <span id="sort-label">
                                        {{ $sort === 'lowest' ? 'Harga Terendah' : ($sort === 'highest' ? 'Harga Tertinggi' : 'Terbaru') }}
                                    </span>

                                    <svg
                                        class="w-3.5 h-3.5 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div
                                    id="sort-menu"
                                    class="hidden absolute right-0 top-full mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-xl p-1.5 z-50"
                                >
                                    @foreach ([
                                        'latest' => 'Terbaru',
                                        'lowest' => 'Harga Terendah',
                                        'highest' => 'Harga Tertinggi'
                                    ] as $value => $label)
                                        <button
                                            type="button"
                                            data-sort="{{ $value }}"
                                            class="min-h-[40px] w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-xs font-semibold transition cursor-pointer
                                            {{ $sort === $value
                                                ? 'bg-blue-50 text-blue-700 font-bold'
                                                : 'text-slate-700 hover:bg-slate-50 hover:text-blue-700' }}"
                                        >
                                            <span>{{ $label }}</span>

                                            @if ($sort === $value)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Tombol Pengatur Kepadatan Kolom Mobile & Lompat ke Grid -->
                            <button type="button"
                                    @click="if (window.innerWidth < 768) { mobileSingleCol = !mobileSingleCol } else { document.getElementById('listing-content')?.scrollIntoView({ behavior: 'smooth' }) }"
                                    class="min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px] p-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-2xs flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                    :title="mobileSingleCol ? 'Ubah ke tampilan 2 kolom' : 'Ubah tampilan grid'"
                                    aria-label="Ubah tampilan grid">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="listing-content">
                    @php
                        $isCatalogPage = $isCatalog ?? request()->is('katalog*');
                        $regularTotal = $listings instanceof \Illuminate\Pagination\LengthAwarePaginator
                            ? $listings->total()
                            : $listings->count();
                        $boostedCollection = $boostedListings ?? collect();
                        $boostedTotal = $isCatalogPage ? $boostedCollection->count() : 0;
                        $totalFound = $regularTotal + $boostedTotal;
                        $resetUrl = $isCatalogPage
                            ? (Route::has('listings.index') ? route('listings.index') : url('/katalog'))
                            : url('/');
                    @endphp

                    @if ($hasFilter ?? false)
                        <div class="mt-4 flex items-center justify-between bg-blue-50 border border-blue-200 rounded-2xl px-4 py-3 text-xs text-blue-900">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <span>Menampilkan hasil filter spesifik (<strong>{{ $totalFound }}</strong> barang ditemukan)</span>
                            </div>
                            <a href="{{ $resetUrl }}" class="min-h-[36px] font-bold text-rose-700 hover:text-rose-800 hover:underline flex items-center gap-1 shrink-0">
                                <span>Reset Semua</span>
                                <span aria-hidden="true">&times;</span>
                            </a>
                        </div>
                    @elseif (!empty($search))
                        <div class="mt-4 flex items-center justify-between bg-blue-50 border border-blue-200 rounded-2xl px-4 py-3 text-xs text-blue-900">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <span>Hasil pencarian untuk: <strong class="font-bold text-blue-800">"{{ $search }}"</strong> ({{ $totalFound }} barang ditemukan)</span>
                            </div>
                            <a href="{{ $resetUrl }}" class="min-h-[36px] font-bold text-rose-700 hover:text-rose-800 hover:underline flex items-center gap-1 shrink-0">
                                <span>Reset Pencarian</span>
                                <span aria-hidden="true">&times;</span>
                            </a>
                        </div>
                    @endif

                    <div class="grid md:grid-cols-3 lg:grid-cols-4 gap-3.5 sm:gap-6 mt-5 sm:mt-6"
                         :class="mobileSingleCol ? 'grid-cols-1' : 'grid-cols-2'">
                        @forelse ($listings as $listing)
                            <x-listing-card :listing="$listing" />
                        @empty
                            <div class="col-span-full rounded-2xl border border-dashed border-amber-300 bg-amber-50/40 px-6 py-12 sm:py-14 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-slate-900">
                                    Belum ada iklan unggulan saat ini
                                </p>
                                <p class="mt-1 text-xs text-slate-600 max-w-md mx-auto leading-relaxed">
                                    Produk yang sedang aktif di-boost oleh mahasiswa akan tampil di beranda. Kamu tetap bisa melihat seluruh barang yang dijual di halaman Katalog.
                                </p>
                                <a href="{{ Route::has('listings.index') ? route('listings.index') : url('/katalog') }}"
                                   class="min-h-[44px] inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-2xs transition">
                                    <span>Lihat Semua Produk di Katalog</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        @endforelse
                    </div>

                    @if ($listings->isNotEmpty())
                        <div class="mt-8 text-center">
                            <a href="{{ Route::has('listings.index') ? route('listings.index') : url('/katalog') }}"
                               class="min-h-[46px] inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-slate-100 hover:bg-blue-600 text-slate-800 hover:text-white font-bold text-xs sm:text-sm transition shadow-2xs">
                                <span>Jelajahi Semua Produk di Katalog</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @endif

                    <div id="listing-results">
                        @if ($listings instanceof \Illuminate\Pagination\LengthAwarePaginator)
                            @if ($listings->total() > 0)
                                <div class="mt-8 sm:mt-10 flex flex-col items-center gap-3">
                                    <div class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
                                        @if ($listings->onFirstPage())
                                            <span class="w-11 h-11 flex items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                                </svg>
                                            </span>
                                        @else
                                            <a href="{{ $listings->previousPageUrl() }}"
                                               class="js-pagination w-11 h-11 flex items-center justify-center rounded-xl bg-slate-100 text-slate-700 hover:bg-blue-100 hover:text-blue-700 transition"
                                               aria-label="Halaman sebelumnya">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                                </svg>
                                            </a>
                                        @endif

                                        @foreach ($listings->getUrlRange(1, $listings->lastPage()) as $page => $url)
                                            <a href="{{ $url }}"
                                               class="js-pagination w-11 h-11 flex items-center justify-center rounded-xl text-sm font-bold transition
                                               {{ $listings->currentPage() == $page
                                                   ? 'bg-blue-600 text-white shadow-xs'
                                                   : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                                                {{ $page }}
                                            </a>
                                        @endforeach

                                        @if ($listings->hasMorePages())
                                            <a href="{{ $listings->nextPageUrl() }}"
                                               class="js-pagination w-11 h-11 flex items-center justify-center rounded-xl bg-slate-100 text-slate-700 hover:bg-blue-100 hover:text-blue-700 transition"
                                               aria-label="Halaman berikutnya">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        @else
                                            <span class="w-11 h-11 flex items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-xs sm:text-sm text-slate-600">
                                        Menampilkan
                                        <span class="font-bold text-slate-900">
                                            {{ $listings->firstItem() }} sampai {{ $listings->lastItem() }}
                                        </span>
                                        dari
                                        <span class="font-bold text-slate-900">
                                            {{ $listings->total() }}
                                        </span>
                                        iklan
                                    </p>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                @guest
                    <div class="mt-6 bg-blue-50 border border-blue-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 text-blue-950 font-medium">
                            <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                            <span>Masuk dengan email kampus untuk melihat kontak penjual dan menawar barang.</span>
                        </div>

                        <a href="{{ Route::has('login') ? route('login') : url('/login') }}"
                           class="min-h-[38px] inline-flex items-center font-bold text-blue-700 underline shrink-0 hover:text-blue-900">
                            Masuk Sekarang &rarr;
                        </a>
                    </div>
                @endguest

            </section>

            <section class="bg-gradient-to-br from-blue-50/90 via-sky-50/50 to-blue-50 rounded-3xl border border-blue-200/80 p-6 sm:p-14 text-center space-y-4 shadow-2xs">
                <div class="inline-flex items-center gap-1.5 text-blue-700 font-extrabold text-[11px] uppercase tracking-wider">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.684A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.316z"/>
                    </svg>
                    <span>Khusus Komunitas Kampus Malang</span>
                </div>

                <h2 class="text-xl sm:text-4xl font-black text-slate-900 tracking-tight leading-tight max-w-2xl mx-auto">
                    Barang Kos Menumpuk? Mau Lulus dan Mengosongkan Kamar?
                </h2>

                <p class="text-xs sm:text-sm text-slate-600 max-w-xl mx-auto leading-relaxed">
                    Ubah buku lama, pakaian, meja belajar, atau monitor lamamu jadi uang saku tambahan. Mahasiswa adik tingkat siap menampung barang lungsuranmu melalui COD langsung.
                </p>

                <div class="pt-2">
                    <a href="{{ Route::has('listings.create') ? route('listings.create') : url('/katalog/pasang') }}"
                       class="min-h-[48px] inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-black text-xs sm:text-sm px-7 sm:px-8 py-3.5 rounded-2xl shadow-md shadow-blue-600/20 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Pasang Iklan Gratis Sekarang</span>
                    </a>
                </div>
            </section>

        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const listingContent = document.getElementById('listing-content');
            const sortDropdown = document.getElementById('sort-dropdown');
            const sortButton = document.getElementById('sort-button');
            let sortMenu = document.getElementById('sort-menu');
            let sortLabel = document.getElementById('sort-label');

            document.querySelectorAll('[data-home-auction-countdown]').forEach((timer) => {
                const initial = Math.max(0, Number(timer.dataset.remainingSeconds || 0));
                const startedAt = performance.now();
                const output = timer.querySelector('[data-home-countdown-text]');
                const status = document.querySelector('[data-home-auction-status]');

                const renderCountdown = () => {
                    const elapsed = Math.floor((performance.now() - startedAt) / 1000);
                    const remaining = Math.max(0, initial - elapsed);

                    const days = Math.floor(remaining / 86400);
                    const hours = Math.floor((remaining % 86400) / 3600);
                    const minutes = Math.floor((remaining % 3600) / 60);
                    const seconds = remaining % 60;
                    const pad = (value) => String(value).padStart(2, '0');

                    if (remaining <= 0) {
                        output.textContent = 'Lelang Ditutup';
                        if (status) {
                            status.textContent = 'Lelang Ditutup';
                            status.classList.remove('bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
                            status.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-300');
                        }
                        return false;
                    }

                    output.textContent = days > 0
                        ? `${days}h ${pad(hours)}:${pad(minutes)}:${pad(seconds)}`
                        : `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
                    return true;
                };

                if (renderCountdown()) {
                    const interval = window.setInterval(() => {
                        if (!renderCountdown()) {
                            window.clearInterval(interval);
                        }
                    }, 1000);
                }
            });

            function loadListings(url, updateHistory = true) {
                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Gagal memuat daftar iklan');
                    }
                    return response.text();
                })
                .then(html => {
                    const parser = new DOMParser();
                    const newPage = parser.parseFromString(html, 'text/html');
                    const newListingContent = newPage.getElementById('listing-content');

                    if (newListingContent && listingContent) {
                        listingContent.innerHTML = newListingContent.innerHTML;
                    }

                    const newSortMenu = newPage.getElementById('sort-menu');
                    const newSortLabel = newPage.getElementById('sort-label');

                    if (newSortMenu && sortMenu) {
                        sortMenu.innerHTML = newSortMenu.innerHTML;
                    }
                    if (newSortLabel && sortLabel) {
                        sortLabel.textContent = newSortLabel.textContent.trim();
                    }
                    if (updateHistory) {
                        window.history.pushState({}, '', url);
                    }
                })
                .catch(error => {
                    console.error(error);
                });
            }

            if (sortButton && sortMenu) {
                sortButton.addEventListener('click', function () {
                    sortMenu.classList.toggle('hidden');
                });
            }

            if (sortMenu) {
                sortMenu.addEventListener('click', function (event) {
                    const option = event.target.closest('[data-sort]');
                    if (!option) return;

                    const selectedSort = option.dataset.sort;
                    const url = new URL(window.location.href);

                    url.searchParams.set('sort', selectedSort);
                    url.searchParams.delete('page');
                    sortMenu.classList.add('hidden');

                    loadListings(url.toString());
                });
            }

            document.addEventListener('click', function (event) {
                if (sortDropdown && !sortDropdown.contains(event.target) && sortMenu) {
                    sortMenu.classList.add('hidden');
                }
            });

            document.addEventListener('click', function (event) {
                const paginationLink = event.target.closest('.js-pagination');
                if (!paginationLink) return;

                event.preventDefault();
                loadListings(paginationLink.href);
            });

            window.addEventListener('popstate', function () {
                loadListings(window.location.href, false);
            });
        });
        </script>
    @endif
</x-layouts.app>
