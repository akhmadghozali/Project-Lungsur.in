<x-layouts.app title="Edit Profil - Lungsur.in">
    <div class="max-w-3xl mx-auto py-2 sm:py-4">
        <div class="mb-4">
            <a href="{{ route('dashboard') }}"
               onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
               class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-blue-50/80 border border-blue-200/80 text-xs font-bold text-blue-700 hover:bg-blue-100 shadow-2xs transition">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <div class="mb-6">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                    <x-icon name="user" class="w-4 h-4" />
                </span>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Edit Profil</h1>
            </div>
            <p class="text-sm text-slate-600 mt-1">Perbarui informasi akun dan foto profil Anda (berlaku untuk Mode Pembeli &amp; Penjual).</p>
        </div>

        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden"
             x-data="{
                 previewUrl: @js($user->avatar ? $user->avatarUrl(160) : null),
                 fileName: 'Tidak ada file yang dipilih',
                 handleFileChange(event) {
                     const file = event.target.files[0];
                     if (file) {
                         this.previewUrl = URL.createObjectURL(file);
                         this.fileName = file.name;
                     }
                 },
                 clearPhoto() {
                     this.previewUrl = null;
                     this.fileName = 'Tidak ada file yang dipilih';
                     if (this.$refs.avatarInput) {
                         this.$refs.avatarInput.value = '';
                     }
                 }
             }">
            {{-- Top pastel accent bar --}}
            <div class="h-3 bg-gradient-to-r from-blue-50 via-slate-50 to-amber-50 border-b border-slate-100"></div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
                @csrf
                @method('PATCH')

                <!-- Foto Profil -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                    <div class="flex items-center gap-5">
                        <div class="w-20 h-20 rounded-full overflow-hidden bg-slate-900 text-white font-bold flex items-center justify-center text-xl shrink-0 ring-4 ring-blue-100/80 shadow-xs">
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="Foto Profil" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!previewUrl">
                                <span>{{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}</span>
                            </template>
                        </div>

                        <div>
                            <label for="avatar" class="block text-sm font-bold text-slate-900 mb-2">Foto Profil</label>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <input type="file"
                                       id="avatar"
                                       name="avatar"
                                       x-ref="avatarInput"
                                       accept="image/jpeg,image/png,image/jpg,image/webp"
                                       @change="handleFileChange($event)"
                                       class="hidden">
                                <label for="avatar"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                    </svg>
                                    <span>Ganti Foto Profil</span>
                                </label>
                                <span class="text-xs text-slate-500 truncate max-w-[180px]" x-text="fileName"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-2">Format: JPG, PNG, atau WEBP. Maksimal 2MB.</p>
                            @error('avatar')
                                <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="button"
                            @click="clearPhoto()"
                            x-show="previewUrl"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold transition cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Hapus Foto</span>
                    </button>
                </div>

                <!-- 2-Column Content -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div class="md:col-span-2 space-y-5">
                        <!-- Nama Lengkap -->
                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-800 mb-1.5">Nama Lengkap</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <x-icon name="user" class="w-4 h-4" />
                                </span>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $user->name) }}"
                                       required
                                       class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">Gunakan nama asli sesuai KTM / identitas mahasiswa.</p>
                            @error('name')
                                <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Kampus -->
                        <div>
                            <label for="campus" class="block text-sm font-bold text-slate-800 mb-1.5">Asal Kampus</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <x-icon name="store" class="w-4 h-4" />
                                </span>
                                <input type="text"
                                       id="campus"
                                       name="campus"
                                       value="{{ old('campus', $user->campus) }}"
                                       placeholder="Contoh: Politeknik Negeri Malang"
                                       class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                            </div>
                            @if ($user->verification_status === 'active')
                                <p class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 mt-1.5">
                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                    <span>Kampus Terverifikasi</span>
                                </p>
                            @endif
                            @error('campus')
                                <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Email (Readonly) -->
                        <div>
                            <label class="block text-sm font-bold text-slate-800 mb-1.5">Email Terdaftar</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </span>
                                <input type="email"
                                       value="{{ $user->email }}"
                                       disabled
                                       class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-200 bg-slate-50 text-slate-600 cursor-not-allowed">
                            </div>
                            <p class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 mt-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>Email Kampus Terverifikasi</span>
                            </p>
                        </div>
                    </div>

                    <!-- Status Akun Card -->
                    <div class="md:col-span-1">
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex items-start gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                    <x-icon name="check" class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold text-slate-500">Status Akun:</div>
                                    <div class="text-xs font-black {{ $user->verification_status === 'active' ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $user->verification_status === 'active' ? 'Mahasiswa Terverifikasi' : ucfirst($user->verification_status) }}
                                    </div>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-200/70">
                                <div class="text-xs font-bold text-slate-800">Mengapa verifikasi penting?</div>
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
                                    Menjamin transaksi aman antar mahasiswa di lingkungan kampus.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard') }}"
                       class="px-5 py-2.5 rounded-xl text-sm font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                        Batal / Kembali
                    </a>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm shadow-blue-600/20 transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
