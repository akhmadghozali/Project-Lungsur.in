<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100/70">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Lengkapi Berkas KTM - Lungsur.in</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100/70 flex flex-col justify-center items-center py-4 sm:py-10 px-3 sm:px-6 lg:px-8 font-sans antialiased text-slate-900 selection:bg-blue-600 selection:text-white">

    <div class="max-w-2xl w-full bg-white rounded-3xl sm:rounded-[2.25rem] shadow-2xl shadow-slate-300/50 border border-slate-200/80 overflow-hidden p-5 sm:p-10 transition-all duration-300"
         x-data="googleKtmForm()">

        <div class="text-center mb-6 sm:mb-8">
            <a href="{{ route('home') }}" class="min-h-[44px] inline-flex items-center gap-2 mb-3 group focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 rounded-xl">
                <span class="w-10 h-10 rounded-2xl bg-blue-600 text-white font-black text-xl flex items-center justify-center shadow-md shadow-blue-500/30 group-hover:scale-105 transition">
                    L
                </span>
                <span class="text-xl font-black tracking-tight text-slate-900">
                    Lungsur<span class="text-blue-600">.in</span>
                </span>
            </a>

            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>

            <h1 class="text-xl sm:text-3xl font-black tracking-tight text-slate-900">
                Verifikasi Identitas Mahasiswa (KTM)
            </h1>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                Akun Google Anda menggunakan email umum (<strong class="text-slate-900">{{ $user->email }}</strong>). Lengkapi asal kampus, NIM, dan unggah foto KTM aktif Anda untuk divalidasi admin.
            </p>
        </div>

        <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center gap-3">
            @if ($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0">
            @else
                <div class="w-11 h-11 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</div>
                <div class="text-xs text-slate-600 truncate">{{ $user->email }}</div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0">
                Menunggu Berkas
            </span>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('auth.google.ktm.submit') }}" 
              method="POST" 
              enctype="multipart/form-data" 
              class="space-y-4">
            @csrf

            <div>
                <label for="campus" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Asal Kampus / Perguruan Tinggi <span class="text-red-600">*</span>
                </label>
                <select name="campus" 
                        id="campus" 
                        x-model="selectedCampus"
                        required 
                        class="w-full min-h-[46px] px-4 py-2.5 rounded-2xl border border-slate-200 bg-white text-slate-900 font-medium text-base sm:text-sm focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition shadow-2xs">
                    <option value="" disabled>Pilih Kampus</option>
                    @foreach ($campusList as $c)
                        <option value="{{ $c->campus_name }}">
                            {{ $c->campus_name }}
                        </option>
                    @endforeach
                    <option value="Lainnya">Kampus Lainnya</option>
                </select>
            </div>

            <div x-show="selectedCampus === 'Lainnya'" x-cloak x-transition>
                <label for="custom_campus" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Kampus Anda <span class="text-red-600">*</span>
                </label>
                <input type="text"
                       name="custom_campus"
                       id="custom_campus"
                       x-model="customCampus"
                       :required="selectedCampus === 'Lainnya'"
                       maxlength="150"
                       class="w-full min-h-[46px] px-4 py-2.5 rounded-2xl border border-slate-200 bg-white text-slate-900 font-medium text-base sm:text-sm focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition shadow-2xs">
            </div>

            <div>
                <label for="nim" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Induk Mahasiswa (NIM) <span class="text-red-600">*</span>
                </label>
                <input type="text" 
                       name="nim" 
                       id="nim" 
                       inputmode="numeric"
                       value="{{ old('nim', $user->nim) }}" 
                       required 
                       class="w-full min-h-[46px] px-4 py-2.5 rounded-2xl border border-slate-200 bg-white text-slate-900 placeholder-slate-500 font-medium text-base sm:text-sm focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition shadow-2xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Foto Kartu Tanda Mahasiswa (KTM) <span class="text-red-600">*</span>
                </label>

                <div class="border-2 border-dashed border-slate-300 hover:border-blue-500 rounded-2xl p-4 sm:p-5 text-center transition cursor-pointer bg-slate-50/50 hover:bg-blue-50/30"
                     @click="$refs.ktmInput.click()"
                     @dragover.prevent="dragOver = true"
                     @dragleave.prevent="dragOver = false"
                     @drop.prevent="handleDrop($event)"
                     :class="{ 'border-blue-500 bg-blue-50/40': dragOver }">

                    <input type="file" 
                           name="ktm_file" 
                           x-ref="ktmInput" 
                           @change="handleFileSelect($event)" 
                           accept="image/jpeg,image/png,image/jpg" 
                           class="hidden" 
                           required>

                    <template x-if="!ktmPreview">
                        <div class="space-y-2 py-1">
                            <div class="w-12 h-12 rounded-2xl bg-white shadow-2xs border border-slate-200 text-blue-600 mx-auto flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-800">
                                Ketuk untuk unggah atau ambil foto KTM
                            </div>
                            <div class="text-[11px] text-slate-600">
                                Format JPG atau PNG, maksimal 2 MB. Pastikan Nama &amp; NIM terbaca jelas.
                            </div>
                        </div>
                    </template>

                    <template x-if="ktmPreview">
                        <div class="space-y-3">
                            <div class="relative inline-block mx-auto">
                                <img :src="ktmPreview" alt="Pratinjau KTM" class="max-h-48 rounded-xl object-contain border border-slate-200 shadow-sm mx-auto">
                                <button type="button" 
                                        @click.stop="removeKtmFile()" 
                                        aria-label="Hapus foto KTM terpilih"
                                        class="absolute -top-3 -right-3 w-11 h-11 rounded-full bg-red-600 text-white text-lg font-bold flex items-center justify-center shadow-md hover:bg-red-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                                    &times;
                                </button>
                            </div>
                            <div class="text-xs font-semibold text-slate-700">
                                <span x-text="ktmFileName"></span> (<span x-text="ktmFileSize"></span>)
                            </div>
                        </div>
                    </template>
                </div>

                <div x-cloak x-show="ktmError" x-transition.opacity class="mt-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-start gap-2">
                    <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-text="ktmError"></span>
                </div>
            </div>

            <div class="pt-3 space-y-2.5">
                <button type="submit" 
                        class="w-full min-h-[48px] py-3.5 px-4 rounded-2xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm tracking-wide shadow-md shadow-blue-500/20 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 transition cursor-pointer flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Ajukan Verifikasi Berkas KTM</span>
                </button>

                <a href="{{ route('login') }}" 
                   class="min-h-[44px] flex items-center justify-center text-center text-xs font-bold text-slate-600 hover:text-slate-900 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 rounded-xl">
                    &larr; Batalkan &amp; Kembali ke Halaman Login
                </a>
            </div>
        </form>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('googleKtmForm', () => ({
                selectedCampus: @js(old('campus', $user->campus ?? '')),
                customCampus: @js(old('custom_campus', '')),
                dragOver: false,
                ktmPreview: null,
                ktmFileName: '',
                ktmFileSize: '',
                ktmError: '',

                handleFileSelect(event) {
                    const file = event.target.files[0];
                    this.processFile(file);
                },

                handleDrop(event) {
                    this.dragOver = false;
                    const file = event.dataTransfer.files[0];
                    if (file) {
                        this.$refs.ktmInput.files = event.dataTransfer.files;
                        this.processFile(file);
                    }
                },

                async processFile(file) {
                    if (!file) return;
                    this.ktmError = '';

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                    const lowerName = (file.name || '').toLowerCase();
                    const hasValidExt = /\.(jpe?g|png|webp)$/i.test(lowerName);

                    if (!allowedTypes.includes(file.type) || !hasValidExt) {
                        this.ktmError = 'Format berkas tidak didukung (PDF/dokumen tidak diperbolehkan). Harap unggah foto KTM berformat JPG, PNG, atau WEBP.';
                        this.ktmPreview = null;
                        this.ktmFileName = '';
                        this.ktmFileSize = '';
                        if (this.$refs.ktmInput) this.$refs.ktmInput.value = '';
                        return;
                    }

                    if (file.size > 2 * 1024 * 1024) {
                        this.ktmError = 'Ukuran berkas KTM melebihi batas maksimal 2 MB. Silakan kompres atau pilih foto yang lebih kecil.';
                        this.ktmPreview = null;
                        this.ktmFileName = '';
                        this.ktmFileSize = '';
                        if (this.$refs.ktmInput) this.$refs.ktmInput.value = '';
                        return;
                    }

                    const optimized = typeof window.compressImageFile === 'function'
                        ? await window.compressImageFile(file, { maxWidth: 1200, maxHeight: 1200, maxBytes: 450 * 1024 })
                        : file;

                    if (optimized !== file && this.$refs.ktmInput) {
                        const dt = new DataTransfer();
                        dt.items.add(optimized);
                        this.$refs.ktmInput.files = dt.files;
                    }

                    this.ktmFileName = optimized.name;
                    this.ktmFileSize = (optimized.size / 1024).toFixed(0) + ' KB';

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.ktmPreview = e.target.result;
                    };
                    reader.readAsDataURL(optimized);
                },

                removeKtmFile() {
                    this.ktmPreview = null;
                    this.ktmFileName = '';
                    this.ktmFileSize = '';
                    if (this.$refs.ktmInput) {
                        this.$refs.ktmInput.value = '';
                    }
                }
            }));
        });
    </script>

</body>
</html>
