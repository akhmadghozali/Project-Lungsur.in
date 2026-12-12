<x-layouts.app>
    <x-slot:title>
        Pasang Iklan Barang - Lungsur.in
    </x-slot:title>

    <div class="max-w-2xl mx-auto space-y-6 py-4 sm:py-6">

        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('dagangan.index') }}"
                   onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
                   class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600 shadow-2xs transition">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali</span>
                </a>
                <div class="flex items-center gap-2 text-xs text-slate-600 font-medium">
                    <a href="{{ url('/') }}" class="hover:text-blue-600 transition">Beranda</a>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span class="text-slate-900 font-bold">Pasang Iklan</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center shadow-md shadow-blue-500/20 shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Pasang Iklan Barang</h1>
                    <p class="text-xs text-slate-600 mt-0.5">Isi detail barang kos atau kuliah yang ingin kamu jual</p>
                </div>
            </div>
        </div>

        <div
            x-data="{
                draftKey: 'lungsurin_draft_iklan_create_{{ auth()->id() ?? 'guest' }}',
                hasServerOld: {{ $errors->any() ? 'true' : 'false' }},
                draftRestored: false,
                isCompressing: false,

                title: @js(old('title', '')),
                price: @js((string) old('price', '')),
                condition: @js(old('condition', '')),
                category_id: @js((string) old('category_id', '')),
                addresses: @js(old('addresses', auth()->user()->addresses ?? '')),
                description: @js(old('description', '')),

                photos: [],
                uploadError: '',
                activePreviewIndex: 0,

                init() {
                    if (!this.hasServerOld) {
                        try {
                            const raw = localStorage.getItem(this.draftKey);
                            if (raw) {
                                const saved = JSON.parse(raw);
                                let restoredAny = false;
                                ['title', 'price', 'condition', 'category_id', 'addresses', 'description'].forEach((k) => {
                                    if (saved[k] !== undefined && saved[k] !== null && String(saved[k]).trim() !== '') {
                                        this[k] = String(saved[k]);
                                        if (k !== 'addresses') restoredAny = true;
                                    }
                                });
                                if (restoredAny) {
                                    this.draftRestored = true;
                                    this.validatePrice();
                                }
                            }
                        } catch (_) {}
                    } else {
                        this.saveDraft();
                    }

                    ['title', 'price', 'condition', 'category_id', 'addresses', 'description'].forEach((k) => {
                        this.$watch(k, () => this.saveDraft());
                    });
                },

                saveDraft() {
                    try {
                        localStorage.setItem(this.draftKey, JSON.stringify({
                            title: this.title,
                            price: this.price,
                            condition: this.condition,
                            category_id: this.category_id,
                            addresses: this.addresses,
                            description: this.description,
                        }));
                    } catch (_) {}
                },

                clearDraft() {
                    try { localStorage.removeItem(this.draftKey); } catch (_) {}
                    this.title = '';
                    this.price = '';
                    this.condition = '';
                    this.category_id = '';
                    this.addresses = @js(auth()->user()->addresses ?? '');
                    this.description = '';
                    this.priceError = '';
                    this.draftRestored = false;
                },

                async handleFileChange(event) {
                    const newFiles = Array.from(event.target.files);
                    if (!newFiles.length) return;

                    this.uploadError = '';

                    if (this.photos.length + newFiles.length > 5) {
                        this.uploadError = 'Unggah maksimal 5 foto.';
                        event.target.value = '';
                        return;
                    }

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    const maxSize = 5 * 1024 * 1024;

                    for (const file of newFiles) {
                        if (!allowedTypes.includes(file.type)) {
                            this.uploadError = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
                            event.target.value = '';
                            return;
                        }
                        if (file.size > maxSize) {
                            this.uploadError = 'Ukuran setiap foto maksimal 5 MB.';
                            event.target.value = '';
                            return;
                        }
                    }

                    this.isCompressing = true;
                    try {
                        for (const rawFile of newFiles) {
                            const optimized = typeof window.compressImageFile === 'function'
                                ? await window.compressImageFile(rawFile, { maxWidth: 1280, maxHeight: 1280, maxBytes: 170 * 1024 })
                                : rawFile;
                            this.photos.push({
                                id: Math.random().toString(36).substring(2, 9),
                                file: optimized,
                                url: URL.createObjectURL(optimized),
                                name: optimized.name
                            });
                        }
                        this.syncFiles();
                    } finally {
                        this.isCompressing = false;
                        event.target.value = '';
                    }
                },

                removePhoto(index) {
                    URL.revokeObjectURL(this.photos[index].url);
                    this.photos.splice(index, 1);
                    this.uploadError = '';
                    if (this.activePreviewIndex >= this.photos.length) {
                        this.activePreviewIndex = Math.max(0, this.photos.length - 1);
                    }
                    this.syncFiles();
                },

                syncFiles() {
                    const dt = new DataTransfer();
                    this.photos.forEach(item => dt.items.add(item.file));
                    if (this.$refs.realInput) {
                        this.$refs.realInput.files = dt.files;
                    }
                },

                priceError: '',
                formError: '',

                get priceDisplay() {
                    const digits = String(this.price || '').replace(/\D/g, '');
                    if (!digits) return '';
                    return Number(digits).toLocaleString('id-ID');
                },

                onPriceInput(event) {
                    const digits = String(event.target.value || '').replace(/\D/g, '').slice(0, 9);
                    this.price = digits;
                    event.target.value = digits ? Number(digits).toLocaleString('id-ID') : '';
                    this.validatePrice();
                },

                get priceNum() {
                    return parseInt(String(this.price || '').replace(/\D/g, ''), 10) || 0;
                },

                validatePrice() {
                    const val = this.priceNum;
                    if (String(this.price || '').trim() === '') {
                        this.priceError = '';
                        return;
                    }
                    if (val < 1000) {
                        this.priceError = 'Harga minimal adalah Rp 1.000.';
                        return;
                    }
                    if (val > 100000000) {
                        this.priceError = 'Harga maksimal adalah Rp 100.000.000 (batas wajar barang kos mahasiswa).';
                        return;
                    }
                    if (val % 1000 !== 0) {
                        this.priceError = 'Harga harus merupakan kelipatan Rp 1.000 (contoh: 25.000 atau 150.000).';
                        return;
                    }
                    this.priceError = '';
                },

                get isPriceValid() {
                    return String(this.price || '').trim() !== '' && this.priceNum >= 1000 && this.priceNum <= 100000000 && this.priceNum % 1000 === 0;
                },

                get canSubmit() {
                    return this.isPriceValid && this.priceError === '';
                },

                get formattedPrice() {
                    if (!this.priceNum) return '';
                    return 'Rp ' + this.priceNum.toLocaleString('id-ID');
                },

                showModal: false,

                openPreview() {
                    if (this.isCompressing) return;
                    this.formError = '';

                    if (this.files.length === 0) {
                        this.formError = 'Minimal 1 foto produk wajib diunggah sebelum melihat pratinjau.';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }
                    if (!String(this.title || '').trim()) {
                        this.formError = 'Nama barang wajib diisi terlebih dahulu.';
                        document.getElementById('judul_barang')?.focus();
                        return;
                    }
                    if (!this.isPriceValid) {
                        this.validatePrice();
                        if (!this.priceError) {
                            this.priceError = 'Harga barang wajib diisi (minimal Rp 1.000, kelipatan Rp 1.000).';
                        }
                        this.formError = this.priceError;
                        this.$nextTick(() => this.$refs.hargaInput?.focus());
                        return;
                    }
                    if (!this.condition) {
                        this.formError = 'Kondisi barang wajib dipilih terlebih dahulu.';
                        document.getElementById('kondisi_barang')?.focus();
                        return;
                    }
                    if (!this.category_id) {
                        this.formError = 'Kategori barang wajib dipilih terlebih dahulu.';
                        document.getElementById('kategori_barang')?.focus();
                        return;
                    }
                    if (!String(this.addresses || '').trim()) {
                        this.formError = 'Lokasi / alamat COD wajib diisi terlebih dahulu.';
                        document.getElementById('lokasi_barang')?.focus();
                        return;
                    }
                    if (!String(this.description || '').trim()) {
                        this.formError = 'Deskripsi barang wajib diisi terlebih dahulu.';
                        document.getElementById('deskripsi_barang')?.focus();
                        return;
                    }

                    this.showModal = true;
                    document.body.style.overflow = 'hidden';
                },

                closePreview() {
                    this.showModal = false;
                    document.body.style.overflow = '';
                },

                submitForm() {
                    if (this.$refs.iklanForm && !this.$refs.iklanForm.reportValidity()) {
                        this.closePreview();
                        return;
                    }
                    try { localStorage.removeItem(this.draftKey); } catch (_) {}
                    this.closePreview();
                    this.$nextTick(() => this.$refs.iklanForm.submit());
                },

                kondisiLabel(val) {
                    const map = {
                        baru: 'Baru',
                        bekas_mulus: 'Bekas Mulus (95 sampai 99%)',
                        bekas_baik: 'Bekas Baik (80 sampai 94%)',
                        bekas_normal: 'Bekas Normal (60 sampai 79%)',
                        bekas_perlu_perbaikan: 'Bekas Perlu Perbaikan',
                    };
                    return map[val] || val;
                },

                get categoryLabel() {
                    const sel = this.$refs.categorySelect;
                    if (!sel || !this.category_id) return 'Belum dipilih';
                    const opt = sel.options[sel.selectedIndex];
                    return opt ? opt.text : 'Belum dipilih';
                }
            }"
            class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden"
        >
            <form
                x-ref="iklanForm"
                method="POST"
                action="{{ route('iklan.store') }}"
                enctype="multipart/form-data"
                class="divide-y divide-slate-100"
            >
                @csrf

                <div x-cloak x-show="draftRestored" class="px-4 sm:px-7 py-3 bg-blue-50/80 border-b border-blue-200 flex flex-wrap items-center justify-between gap-2 text-xs text-blue-900">
                    <span class="font-semibold">Draf isian sebelumnya dipulihkan otomatis. Silakan pilih ulang foto jika halaman sempat dimuat ulang.</span>
                    <button type="button" @click="clearDraft()" class="min-h-[36px] px-3 py-1 rounded-lg bg-white border border-blue-200 text-blue-700 hover:bg-blue-100 font-bold cursor-pointer">
                        Hapus Draf
                    </button>
                </div>

                <div class="px-4 sm:px-7 py-5 space-y-5">
                    <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-5 h-5 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center text-[10px] font-extrabold shrink-0">1</span>
                        <span>Informasi Barang</span>
                    </h2>

                    <div class="space-y-1.5">
                        <label for="judul_barang" class="block text-sm font-bold text-slate-800">
                            Judul Barang
                            <span class="text-rose-600 ml-0.5">*</span>
                        </label>
                        <input
                            id="judul_barang"
                            type="text"
                            name="title"
                            maxlength="200"
                            required
                            x-model="title"
                            class="w-full min-h-[46px] px-4 py-2.5 text-base sm:text-sm rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition"
                        >
                        @error('title')
                            <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <div class="space-y-1.5">
                            <label for="harga_barang" class="block text-sm font-bold text-slate-800">
                                Harga (Rp)
                                <span class="text-rose-600 ml-0.5">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-600 pointer-events-none select-none">Rp</span>
                                <input type="hidden" name="price" :value="priceNum || ''">
                                <input
                                    id="harga_barang"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    x-ref="hargaInput"
                                    :value="priceDisplay"
                                    @input="onPriceInput($event)"
                                    @blur="validatePrice()"
                                    placeholder="50.000"
                                    required
                                    :class="priceError ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-200 focus:border-blue-600 focus:ring-blue-100'"
                                    class="w-full min-h-[46px] pl-10 pr-4 py-2.5 text-base sm:text-sm rounded-xl border bg-slate-50/60 text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 transition"
                                >
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Kelipatan Rp 1.000 (maks. Rp 100.000.000 untuk barang kos). Format titik ribuan otomatis dirapikan.
                            </p>
                            <div x-cloak x-show="priceError" x-transition.opacity class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="priceError"></span>
                            </div>
                            <div x-cloak x-show="isPriceValid" x-transition.opacity class="text-xs text-emerald-700 font-bold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="formattedPrice"></span>
                            </div>
                            @error('price')
                                <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="kondisi_barang" class="block text-sm font-bold text-slate-800">
                                Kondisi Barang
                                <span class="text-rose-600 ml-0.5">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="kondisi_barang"
                                    name="condition"
                                    required
                                    x-model="condition"
                                    class="w-full min-h-[46px] appearance-none px-4 py-2.5 pr-9 text-base sm:text-sm rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition cursor-pointer"
                                >
                                    <option value="" disabled>Pilih kondisi...</option>
                                    <option value="baru">Baru</option>
                                    <option value="bekas_mulus">Bekas Mulus (95 sampai 99%)</option>
                                    <option value="bekas_baik">Bekas Baik (80 sampai 94%)</option>
                                    <option value="bekas_normal">Bekas Normal (60 sampai 79%)</option>
                                    <option value="bekas_perlu_perbaikan">Bekas Perlu Perbaikan</option>
                                </select>
                                <svg class="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                            @error('condition')
                                <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <div class="space-y-1.5">
                            <label for="kategori_barang" class="block text-sm font-bold text-slate-800">
                                Kategori
                                <span class="text-rose-600 ml-0.5">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="kategori_barang"
                                    name="category_id"
                                    x-ref="categorySelect"
                                    required
                                    x-model="category_id"
                                    class="w-full min-h-[46px] appearance-none px-4 py-2.5 pr-9 text-base sm:text-sm rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition cursor-pointer"
                                >
                                    <option value="" disabled>Pilih kategori...</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                <svg class="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                            @error('category_id')
                                <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="lokasi_barang" class="block text-sm font-bold text-slate-800">
                                Lokasi / Area Kampus
                                <span class="text-rose-600 ml-0.5">*</span>
                            </label>
                            <input
                                id="lokasi_barang"
                                type="text"
                                name="addresses"
                                maxlength="255"
                                required
                                x-model="addresses"
                                class="w-full min-h-[46px] px-4 py-2.5 text-base sm:text-sm rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition"
                            >
                            @error('addresses')
                                <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="px-4 sm:px-7 py-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-5 h-5 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center text-[10px] font-extrabold shrink-0">2</span>
                            <span>Foto Barang</span>
                            <span class="text-rose-600 ml-0.5">*</span>
                        </h2>
                        <span class="text-xs font-bold text-slate-600" x-text="photos.length + ' / 5 Foto'"></span>
                    </div>

                    <div>
                        <input
                            type="file"
                            name="images[]"
                            multiple
                            x-ref="realInput"
                            class="hidden"
                        >

                        <input
                            id="foto_barang_input"
                            type="file"
                            multiple
                            accept="image/png,image/jpeg,image/webp"
                            x-ref="fileSelector"
                            @change="handleFileChange($event)"
                            class="hidden"
                        >

                        <div
                            x-show="photos.length === 0"
                            @click="$refs.fileSelector.click()"
                            class="flex flex-col items-center justify-center gap-3 border-2 border-dashed border-slate-300 hover:border-blue-500 bg-slate-50/50 hover:bg-blue-50/30 rounded-2xl p-6 sm:p-8 cursor-pointer transition group"
                        >
                            <div class="w-14 h-14 rounded-2xl bg-blue-100 group-hover:bg-blue-600 text-blue-600 group-hover:text-white flex items-center justify-center transition shadow-sm">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                                </svg>
                            </div>
                            <div class="text-center">
                                <p class="text-sm font-bold text-slate-900 group-hover:text-blue-700 transition">
                                    Unggah Foto Barang (Maks. 5 Foto)
                                </p>
                                <p class="text-xs text-slate-600 mt-1">
                                    Ketuk tombol (+) ini untuk memilih foto. Format JPG, JPEG, PNG, WEBP (Maks. 5 MB/foto).
                                </p>
                            </div>
                        </div>

                        <div x-cloak x-show="photos.length > 0" class="space-y-3">
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                <template x-for="(photo, index) in photos" :key="photo.id">
                                    <div class="aspect-square rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 relative group shadow-xs">
                                        <img
                                            :src="photo.url"
                                            :alt="photo.name"
                                            class="w-full h-full object-cover"
                                        >

                                        <div class="absolute top-2 left-2 bg-slate-900/75 backdrop-blur-xs text-white text-[10px] font-bold px-2 py-0.5 rounded-md" x-text="index + 1"></div>

                                        <div x-show="index === 0" class="absolute bottom-2 left-2 bg-blue-600/95 backdrop-blur-xs text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md shadow-xs">
                                            Utama
                                        </div>

                                        <button
                                            type="button"
                                            @click="removePhoto(index)"
                                            class="absolute top-1.5 right-1.5 w-10 h-10 sm:w-8 sm:h-8 bg-rose-600 hover:bg-rose-700 text-white rounded-full flex items-center justify-center shadow-md transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                            title="Hapus foto ini"
                                            aria-label="Hapus foto ini"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </div>
                                </template>

                                <div
                                    x-show="photos.length < 5"
                                    @click="$refs.fileSelector.click()"
                                    class="aspect-square rounded-2xl border-2 border-dashed border-slate-300 hover:border-blue-500 bg-slate-50 hover:bg-blue-50/40 flex flex-col items-center justify-center gap-1.5 cursor-pointer transition text-slate-600 hover:text-blue-600 group"
                                    title="Tambah foto berikutnya"
                                >
                                    <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 group-hover:border-blue-300 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition shadow-xs text-slate-700">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-bold">Tambah Foto</span>
                                    <span class="text-[11px] text-slate-600" x-text="'(' + photos.length + '/5)'"></span>
                                </div>
                            </div>
                        </div>

                        <div x-cloak x-show="isCompressing" class="mt-2.5 text-xs text-blue-700 font-semibold flex items-center gap-1.5">
                            <svg class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span>Mengoptimalkan ukuran foto agar unggahan lancar...</span>
                        </div>

                        <div x-cloak x-show="uploadError" class="mt-2.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-text="uploadError"></span>
                        </div>

                        @error('images')
                            <p class="mt-2 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                        @error('images.*')
                            <p class="mt-1 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="flex items-start gap-2.5 text-xs text-slate-700 bg-blue-50/60 border border-blue-100 rounded-xl px-4 py-3">
                        <svg class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Unggah hingga 5 foto produk dari berbagai sudut agar calon pembeli dapat melihat kondisi barang dengan jelas. Foto pertama otomatis menjadi foto utama.</span>
                    </div>
                </div>

                <div class="px-4 sm:px-7 py-5 space-y-4">
                    <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-5 h-5 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center text-[10px] font-extrabold shrink-0">3</span>
                        <span>Deskripsi Barang</span>
                    </h2>

                    <div class="space-y-1.5">
                        <label for="deskripsi_barang" class="block text-sm font-bold text-slate-800">
                            Deskripsi
                            <span class="text-rose-600 ml-0.5">*</span>
                        </label>
                        <textarea
                            id="deskripsi_barang"
                            name="description"
                            rows="5"
                            required
                            maxlength="2000"
                            x-model="description"
                            class="w-full px-4 py-3 text-base sm:text-sm rounded-xl border border-slate-200 bg-slate-50/60 text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100 transition resize-none leading-relaxed"
                        ></textarea>
                        @error('description')
                            <p class="text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                        <p class="text-[11px] text-slate-600 text-right">Maks. 2.000 karakter</p>
                    </div>
                </div>

                <div class="px-4 sm:px-7 py-5 bg-slate-50/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <a
                        href="{{ url('/') }}"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center text-center px-6 py-2.5 text-sm font-bold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600"
                    >
                        Batal
                    </a>

                    <div x-cloak x-show="formError" x-transition.opacity class="w-full sm:w-auto rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700">
                        <span x-text="formError"></span>
                    </div>

                    <button
                        id="btn-preview-iklan"
                        type="button"
                        @click="openPreview()"
                        :title="canSubmit ? 'Lihat pratinjau iklan sebelum dipasang' : 'Isi harga yang valid (minimal Rp 1.000, kelipatan Rp 1.000)'"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center gap-2 px-8 py-2.5 text-sm font-black rounded-xl transition bg-blue-600 hover:bg-blue-700 text-white shadow-md shadow-blue-500/25 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>Preview Iklan</span>
                    </button>
                </div>

            </form>

            <div
                x-cloak
                x-show="showModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @keydown.escape.window="closePreview()"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-preview-title"
            >
                <div
                    class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs"
                    @click="closePreview()"
                ></div>

                <div
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                    class="relative z-10 bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl w-full max-w-lg max-h-[88dvh] overflow-y-auto overflow-x-hidden"
                >
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 id="modal-preview-title" class="text-sm font-black text-slate-900">Pratinjau Iklan</h2>
                                <p class="text-[11px] text-slate-600">Begini tampilan iklanmu di halaman publik</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="closePreview()"
                            class="w-11 h-11 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"
                            aria-label="Tutup pratinjau"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4">

                        <div class="rounded-xl overflow-hidden bg-slate-100 aspect-video flex items-center justify-center border border-slate-200 relative group">
                            <template x-if="photos.length > 0">
                                <div class="w-full h-full relative">
                                    <template x-for="(photo, idx) in photos" :key="photo.id">
                                        <div
                                            x-show="activePreviewIndex === idx"
                                            x-transition:enter="transition ease-out duration-200"
                                            x-transition:enter-start="opacity-0 scale-98"
                                            x-transition:enter-end="opacity-100 scale-100"
                                            class="w-full h-full flex items-center justify-center"
                                        >
                                            <img :src="photo.url" :alt="title" class="w-full h-full object-cover">
                                        </div>
                                    </template>

                                    <button
                                        type="button"
                                        x-show="photos.length > 1"
                                        @click="activePreviewIndex = (activePreviewIndex === 0) ? photos.length - 1 : activePreviewIndex - 1"
                                        class="absolute left-2.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/70 hover:bg-slate-900/90 text-white flex items-center justify-center backdrop-blur-xs transition shadow-md cursor-pointer"
                                        aria-label="Foto sebelumnya"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        x-show="photos.length > 1"
                                        @click="activePreviewIndex = (activePreviewIndex === photos.length - 1) ? 0 : activePreviewIndex + 1"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/70 hover:bg-slate-900/90 text-white flex items-center justify-center backdrop-blur-xs transition shadow-md cursor-pointer"
                                        aria-label="Foto berikutnya"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>

                                    <div x-show="photos.length > 1" class="absolute bottom-2.5 left-0 right-0 flex items-center justify-center gap-1.5 z-10">
                                        <template x-for="(photo, idx) in photos" :key="'dot-' + idx">
                                            <button
                                                type="button"
                                                @click="activePreviewIndex = idx"
                                                class="h-2 rounded-full transition-all duration-200 cursor-pointer"
                                                :class="activePreviewIndex === idx ? 'w-5 bg-blue-600' : 'w-2 bg-white/80 hover:bg-white'"
                                            ></button>
                                        </template>
                                    </div>

                                    <div x-show="photos.length > 1" class="absolute top-2.5 right-2.5 bg-slate-900/75 backdrop-blur-xs text-white text-[10px] font-bold px-2 py-0.5 rounded-md">
                                        <span x-text="(activePreviewIndex + 1) + ' / ' + photos.length"></span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="photos.length === 0">
                                <div class="flex flex-col items-center gap-2 text-slate-500">
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-xs font-medium">Belum ada foto</span>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-3">

                            <div class="flex items-start justify-between gap-3">
                                <h3
                                    class="text-base font-black text-slate-900 leading-snug flex-1 min-w-0 break-words [overflow-wrap:anywhere]"
                                    x-text="title || '(Judul belum diisi)'"
                                ></h3>
                                <span class="text-lg font-black text-blue-700 shrink-0" x-text="formattedPrice || 'Rp 0'"></span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span
                                    x-show="condition"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full"
                                    :class="condition === 'baru'
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : 'bg-amber-100 text-amber-800'"
                                    x-text="kondisiLabel(condition)"
                                ></span>
                                <span
                                    x-show="!condition"
                                    class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600"
                                >Kondisi belum dipilih</span>

                                <span
                                    x-show="category_id"
                                    class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700"
                                    x-text="categoryLabel"
                                ></span>
                            </div>

                            <div x-show="addresses" class="flex items-center gap-1.5 text-xs text-slate-600">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="min-w-0 break-words [overflow-wrap:anywhere]" x-text="addresses"></span>
                            </div>

                            <hr class="border-slate-100">

                            <div class="space-y-1">
                                <p class="text-xs font-bold text-slate-600 uppercase tracking-wide">Deskripsi</p>
                                <p
                                    class="text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]"
                                    x-text="description || '(Deskripsi belum diisi)'"
                                ></p>
                            </div>

                            <div class="flex items-center gap-2.5 pt-2 border-t border-slate-100">
                                <img src="{{ auth()->user()?->avatarUrl(80) }}"
                                     alt="{{ auth()->user()?->name ?? 'Pengguna Lungsur.in' }}"
                                     class="w-8 h-8 rounded-full object-cover border border-slate-200 bg-slate-100 shrink-0">
                                <div>
                                    <p class="text-xs font-bold text-slate-900">{{ auth()->user()?->name ?? 'Pengguna Lungsur.in' }}</p>
                                    <p class="text-[11px] text-slate-600">Baru saja</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 pb-5 flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-3">
                        <button
                            id="btn-modal-kembali"
                            type="button"
                            @click="closePreview()"
                            class="flex-1 min-h-[46px] py-2.5 text-sm font-bold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition text-center cursor-pointer"
                        >
                            &larr; Kembali Edit
                        </button>

                        <button
                            id="btn-modal-pasang"
                            type="button"
                            @click="submitForm()"
                            class="flex-1 min-h-[46px] inline-flex items-center justify-center gap-2 py-2.5 text-sm font-black bg-blue-600 hover:bg-blue-700 text-white rounded-xl shadow-md shadow-blue-500/25 transition cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>Konfirmasi &amp; Pasang Iklan</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <p class="text-center text-xs text-slate-600 pb-2">
            Dengan memasang iklan, kamu menyetujui
            <a href="{{ route('terms') }}" class="text-blue-600 font-bold hover:underline">Syarat &amp; Ketentuan</a>
            Lungsur.in.
        </p>

    </div>
</x-layouts.app>
