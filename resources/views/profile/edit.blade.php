<x-layouts.app title="Edit Profil - Lungsur.in">
    <div class="max-w-2xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('dashboard') }}"
               onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
               class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600 shadow-2xs transition">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali</span>
            </a>
        </div>
        <div class="mb-6">
            <h1 class="text-2xl font-black text-slate-900">Edit Profil</h1>
            <p class="text-sm text-slate-600 mt-1">Perbarui informasi akun dan foto profil Anda (berlaku untuk Mode Pembeli &amp; Penjual).</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs p-6 sm:p-8"
             x-data="{
                 previewUrl: @js($user->avatar ? $user->avatarUrl(160) : null),
                 handleFileChange(event) {
                     const file = event.target.files[0];
                     if (file) {
                         this.previewUrl = URL.createObjectURL(file);
                     }
                 }
             }">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PATCH')

                <!-- Foto Profil -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5 pb-6 border-b border-slate-100">
                    <div class="w-20 h-20 rounded-full overflow-hidden bg-slate-900 text-white font-bold flex items-center justify-center text-xl shrink-0 ring-4 ring-slate-100">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Foto Profil" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!previewUrl">
                            <span>{{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}</span>
                        </template>
                    </div>

                    <div class="flex-1">
                        <label for="avatar" class="block text-sm font-bold text-slate-800 mb-1">Foto Profil</label>
                        <input type="file"
                               id="avatar"
                               name="avatar"
                               accept="image/jpeg,image/png,image/jpg,image/webp"
                               @change="handleFileChange($event)"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                        <p class="text-xs text-slate-500 mt-1.5">Format: JPG, PNG, atau WEBP. Maksimal 2MB.</p>
                        @error('avatar')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Nama Lengkap -->
                <div>
                    <label for="name" class="block text-sm font-bold text-slate-800 mb-1.5">Nama Lengkap</label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $user->name) }}"
                           required
                           class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                    @error('name')
                        <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Kampus -->
                <div>
                    <label for="campus" class="block text-sm font-bold text-slate-800 mb-1.5">Asal Kampus</label>
                    <input type="text"
                           id="campus"
                           name="campus"
                           value="{{ old('campus', $user->campus) }}"
                           placeholder="Contoh: Universitas Brawijaya"
                           class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                    @error('campus')
                        <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email (Readonly) -->
                <div>
                    <label class="block text-sm font-bold text-slate-800 mb-1.5">Email Terdaftar</label>
                    <input type="email"
                           value="{{ $user->email }}"
                           disabled
                           class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-200 bg-slate-50 text-slate-500 cursor-not-allowed">
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard') }}"
                       class="px-5 py-2.5 rounded-xl text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                        Kembali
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
