@extends('layouts.app')

@section('title', 'Boost Iklan - ' . $listing->title . ' - Lungsur.in')

@section('content')
<div class="max-w-4xl mx-auto py-6 sm:py-10 px-4">
    {{-- Tombol Kembali & Breadcrumb --}}
    <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
        <a href="{{ route('dagangan.index') }}"
           onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
           class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-amber-300 hover:text-amber-700 shadow-2xs transition">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold truncate">Boost Iklan</span>
        </nav>
    </div>

    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-amber-500/20 mb-8 relative overflow-hidden">
        <div class="relative z-10 max-w-xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-white text-xs font-bold mb-3">
                <x-icon name="rocket" class="w-3.5 h-3.5" />
                <span>Fitur Promosi Prioritas Mahasiswa</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight mb-2">
                Naikkan Iklanmu ke Posisi Teratas!
            </h1>
            <p class="text-amber-100 text-sm leading-relaxed">
                Buat barang kosmu lebih cepat laku. Iklan yang di-boost otomatis meloncat ke posisi paling atas di halaman utama dan katalog pencarian mahasiswa selama <strong>30 Hari Penuh</strong>.
            </p>
        </div>
        {{-- Decorative Icon --}}
        <div class="absolute right-6 -bottom-4 text-white/10 select-none pointer-events-none hidden md:block">
            <x-icon name="rocket" class="w-32 h-32" />
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Kolom Kiri: Rincian Iklan & Paket --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Kartu Preview Iklan --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">
                    Barang yang Dipromosikan
                </h2>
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
                            Rp {{ number_format($listing->price, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Kartu Rincian Paket Boost --}}
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-6 shadow-md relative overflow-hidden">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <span class="text-xs font-bold text-amber-400 uppercase tracking-wider">Paket Spesial Mahasiswa</span>
                        <h3 class="text-xl font-black mt-1">Boost 30 Hari</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-amber-400 text-slate-900 text-xs font-black">
                        Hemat 80%
                    </span>
                </div>

                <div class="mb-6">
                    <span class="text-3xl font-black text-white">Rp 5.000</span>
                    <span class="text-slate-400 text-xs">/ 30 hari penuh</span>
                </div>

                <ul class="space-y-2.5 text-xs text-slate-300">
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Prioritas posisi #1 di halaman Katalog & Pencarian</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Lencana kilat khusus <strong>Iklan Unggulan</strong></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Dilihat lebih banyak mahasiswa pencari perlengkapan kos</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Masa aktif 30 hari sejak disetujui Admin</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Kolom Kanan: Form Pembayaran & Upload Bukti --}}
        <div class="lg:col-span-7">
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900 mb-1">
                    Instruksi Pembayaran QRIS Statis
                </h2>
                <p class="text-xs text-slate-500 mb-6">
                    Silakan scan kode QRIS resmi Lungsur.in di bawah ini dan bayar tepat senilai <strong>Rp 5.000</strong>. Mendukung semua aplikasi e-Wallet dan Mobile Banking.
                </p>

                {{-- Kotak QRIS Statis --}}
                <div class="mb-6">
                    <x-qris-static-box :amount="5000" accent="amber" />
                </div>

                {{-- Formulir Upload Bukti Transfer --}}
                <form action="{{ route('boost.store', $listing->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5" x-data="{
                    previewUrl: null,
                    proofError: '',
                    isProcessing: false,
                    maxProofBytes: 2 * 1024 * 1024,
                    allowedMimes: ['image/jpeg', 'image/png', 'image/webp'],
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

                        this.isProcessing = true;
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
                            this.isProcessing = false;
                        }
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
                    handleSubmit(event) {
                        const file = this.$refs.fileInput?.files?.[0];
                        if (!file || this.proofError) {
                            event.preventDefault();
                            if (!this.proofError) {
                                this.proofError = 'Harap unggah foto bukti pembayaran maksimal 2 MB sebelum mengirim.';
                            }
                        }
                    }
                }" @submit="handleSubmit($event)">
                    @csrf
                    <input type="hidden" name="payment_channel" value="qris">

                    {{-- Banner Metode Pembayaran --}}
                    <div class="rounded-2xl bg-amber-50/80 border border-amber-200/70 p-3.5 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-xs">
                                <x-icon name="rocket" class="w-4 h-4" />
                            </div>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Metode Pembayaran</div>
                                <div class="text-[11px] text-slate-600 font-medium">QRIS Statis Lungsur.in (Semua Bank & e-Wallet)</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-wider">
                            QRIS Statis
                        </span>
                    </div>

                    {{-- Unggah Gambar Bukti Transfer --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">
                            Unggah Foto Struk / Screenshot Bukti Pembayaran QRIS <span class="text-rose-500">*</span>
                        </label>
                        
                        <div class="border-2 border-dashed border-slate-300 rounded-2xl p-4 sm:p-6 text-center hover:border-amber-400 transition bg-slate-50/50">
                            {{-- Preview Gambar --}}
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
                                    Klik untuk memilih berkas struk pembayaran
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
                                   class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer">
                        </div>
                        <div x-show="proofError" x-cloak role="alert" class="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800" x-text="proofError"></div>
                        @error('proof_image')
                            <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="pt-2 flex flex-col sm:flex-row items-center gap-3">
                        <button type="submit" 
                                class="w-full sm:flex-1 py-3 px-6 rounded-2xl bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white font-bold text-sm tracking-wide shadow-md shadow-amber-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                            <x-icon name="rocket" class="w-4 h-4 shrink-0" />
                            <span>Kirim Bukti QRIS &amp; Ajukan Boost (Rp 5.000)</span>
                        </button>
                        <a href="{{ route('dashboard') }}" 
                           class="w-full sm:w-auto py-3 px-5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold text-xs text-center transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

