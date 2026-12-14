@extends('layouts.app')

@section('content')
@php
    $currentUser = auth()->user();
    $userData = $currentUser ? [
        'id' => $currentUser->id,
        'name' => $currentUser->name,
        'campus' => $currentUser->campus,
        'is_verified' => $currentUser->verification_status === 'active'
    ] : null;
@endphp
<div class="flex-1 w-full flex flex-col min-w-0"
     x-data="chatApp({{ \Illuminate\Support\Js::from($selectedListing) }}, {{ \Illuminate\Support\Js::from($userData) }})"
     x-init="initChat()">

    <div class="mb-3 flex items-center justify-between">
        <a href="{{ route('dashboard') }}"
           onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
           class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600 shadow-2xs transition">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs flex overflow-hidden h-[calc(100dvh-11rem)] sm:h-[calc(100dvh-10.5rem)] md:h-[calc(100dvh-10rem)] min-h-[460px] max-h-[760px]">

        <aside class="w-full md:w-[350px] lg:w-[390px] h-full min-h-0 border-r border-slate-200/80 flex flex-col bg-white flex-shrink-0"
               :class="activeRoom ? 'hidden md:flex' : 'flex'">

            <div class="p-3.5 sm:p-4 border-b border-slate-100 space-y-2.5 sm:space-y-3">
                <div class="flex items-center justify-between">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Pesan</h1>
                    <span class="text-xs bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-full font-bold" 
                          x-text="chatRooms.length + ' Aktif'"></span>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                        </svg>
                    </span>
                    <input type="text" 
                           x-model="searchQuery" 
                           aria-label="Cari obrolan atau iklan"
                           class="w-full min-h-[44px] pl-10 pr-4 py-2 text-base sm:text-xs bg-slate-50 border border-slate-200/90 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"/>
                </div>
            </div>

            <div x-show="isLoadingRooms" class="p-4 space-y-3 flex-1 overflow-y-auto">
                <template x-for="i in 4" :key="i">
                    <div class="flex items-center gap-3 p-2">
                        <div class="w-12 h-12 bg-slate-200 rounded-full flex-shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-3.5 bg-slate-200 rounded-md w-3/4"></div>
                            <div class="h-2.5 bg-slate-100 rounded-md w-1/2"></div>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="!isLoadingRooms && chatRooms.length === 0" class="flex-1 flex flex-col items-center justify-center p-6 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-bold text-slate-900">Belum Ada Percakapan</p>
                    <p class="text-xs text-slate-600 leading-relaxed max-w-[240px] mx-auto">
                        Cari barang kos atau kuliah yang kamu butuhkan, lalu ketuk "Hubungi Penjual" untuk mulai berdiskusi.
                    </p>
                </div>
                <a href="{{ route('listings.index') }}" 
                   class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                    <span>Jelajahi Katalog</span>
                </a>
            </div>

            <div x-show="!isLoadingRooms && chatRooms.length > 0 && filteredRooms.length === 0" class="flex-1 flex flex-col items-center justify-center p-6 text-center text-slate-600 space-y-1 text-xs">
                <p class="font-bold text-slate-800">Tidak ada percakapan ditemukan</p>
                <p class="text-[11px]">Coba kata kunci nama lawan bicara atau judul barang lain.</p>
            </div>

            <div x-show="!isLoadingRooms && filteredRooms.length > 0" class="flex-1 min-h-0 overflow-y-auto overscroll-contain divide-y divide-slate-100">
                <template x-for="room in filteredRooms" :key="room.id">
                    <div @click="selectRoom(room)" 
                         class="flex items-center gap-3 p-3.5 cursor-pointer transition select-none min-h-[68px]"
                         :class="activeRoom && activeRoom.id === room.id ? 'bg-blue-50/70 border-l-4 border-blue-600' : 'hover:bg-slate-50'">
                        <!-- Avatar & Status Dot -->
                        <div class="relative flex-shrink-0">
                            <template x-if="room.avatar_url">
                                <img :src="room.avatar_url"
                                     :alt="room.name"
                                     class="w-11 h-11 rounded-full object-cover border border-slate-200 bg-slate-100 shadow-xs">
                            </template>
                            <template x-if="!room.avatar_url">
                                <div class="w-11 h-11 rounded-full bg-slate-900 text-white font-bold flex items-center justify-center text-xs shadow-xs" 
                                     x-text="room.initials"></div>
                            </template>
                            <span class="absolute bottom-0 right-0 w-3 h-3 border-2 border-white rounded-full" 
                                  :class="room.is_online ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-0.5">
                                <h2 class="text-xs sm:text-sm font-bold truncate text-slate-900" x-text="room.name"></h2>
                                <span class="text-[11px] font-semibold flex-shrink-0 ml-1 text-slate-600" x-text="room.time"></span>
                            </div>
                            <!-- Judul Listing Terkait (jika ada) -->
                            <template x-if="room.listing && room.listing.title">
                                <p class="text-[11px] font-bold text-blue-700 truncate mb-0.5 flex items-center gap-1">
                                    <svg class="w-2.5 h-2.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    <span x-text="room.listing.title"></span>
                                </p>
                            </template>

                            <p class="text-xs truncate" 
                               :class="room.unread_count > 0 ? 'text-slate-900 font-bold' : 'text-slate-600'" 
                               x-text="room.last_message"></p>
                        </div>

                        <span x-show="room.unread_count > 0" 
                              class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0 shadow-xs" 
                              x-text="room.unread_count"></span>
                    </div>
                </template>
            </div>
        </aside>

        <section class="flex-1 h-full min-h-0 min-w-0 flex flex-col bg-white overflow-hidden relative"
                 :class="!activeRoom ? 'hidden md:flex' : 'flex'">
            <!-- KONDISI A: JIKA BELUM MEMILIH ROOM CHAT -->
            <div x-show="!activeRoom" class="flex-1 w-full h-full flex items-center justify-center p-6 bg-gradient-to-br from-slate-50 via-blue-50/20 to-slate-50">
                <div class="max-w-md w-full p-8 bg-white/95 backdrop-blur-md rounded-3xl border border-slate-200/70 shadow-lg shadow-blue-500/5 text-center space-y-4">
                    <!-- Icon Wadah Chat Lungsur.in -->
                    <div class="w-16 h-16 rounded-2xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-500/25 text-white mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </div>

                    <div class="space-y-1.5">
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
                            Ruang Obrolan &amp; Negosiasi
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Pilih salah satu percakapan di kolom kiri untuk menawar harga, menanyakan kondisi barang, dan menyepakati transaksi sesama mahasiswa Malang.
                        </p>
                    </div>

                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-100">
                            <svg class="w-3.5 h-3.5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Tips: Pastikan detail kondisi barang sudah jelas sebelum menyepakati harga.</span>
                        </span>
                    </div>

                </div>
            </div>

            <div x-show="activeRoom" class="flex-1 flex flex-col h-full min-h-0 min-w-0 overflow-hidden" style="display: none;">
                <!-- Active Chat Header -->
                <div class="px-3.5 sm:px-6 py-2.5 sm:py-3 border-b border-slate-200/80 flex items-center justify-between gap-2 bg-white z-10 flex-shrink-0">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <!-- Tombol Kembali ke Sidebar di Layar Ponsel -->
                        <button type="button" 
                                @click="activeRoom = null" 
                                aria-label="Kembali ke daftar percakapan"
                                class="md:hidden w-11 h-11 -ml-1 flex items-center justify-center text-slate-600 hover:text-slate-900 rounded-xl hover:bg-slate-100 transition shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>

                        <div class="relative flex-shrink-0">
                            <template x-if="activeRoom?.avatar_url">
                                <img :src="activeRoom.avatar_url"
                                     :alt="activeRoom?.name || 'Pengguna'"
                                     class="w-10 h-10 rounded-full object-cover border border-slate-200 bg-slate-100 shadow-xs">
                            </template>
                            <template x-if="!activeRoom?.avatar_url">
                                <div class="w-10 h-10 rounded-full bg-slate-900 text-white font-bold flex items-center justify-center text-xs shadow-xs" 
                                     x-text="activeRoom?.initials"></div>
                            </template>
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 border-2 border-white rounded-full"
                                  :class="activeRoom?.is_blocked ? (activeRoom?.block_type === 'permanent' ? 'bg-red-500' : 'bg-amber-500') : 'bg-emerald-500'"></span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight truncate" x-text="activeRoom?.name"></h2>
                            <p class="text-[11px] font-semibold flex items-center gap-1.5 mt-0.5 truncate"
                               :class="activeRoom?.is_blocked ? (activeRoom?.block_type === 'permanent' ? 'text-red-600' : 'text-amber-600') : 'text-emerald-700'">
                                <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                      :class="activeRoom?.is_blocked ? (activeRoom?.block_type === 'permanent' ? 'bg-red-500' : 'bg-amber-500') : 'bg-emerald-600'"></span>
                                <span class="truncate" x-text="activeRoom?.is_blocked ? (activeRoom?.block_type === 'permanent' ? 'Akun diblokir permanen' : 'Akun diblokir sementara') : activeRoom?.statusText"></span>
                            </p>
                        </div>
                    </div>

                    <!-- AKSI HEADER CHAT -->
                    <div class="flex items-center gap-2 shrink-0">
                        {{-- Tombol Laporkan Akun --}}
                        <button type="button"
                                @click="openReportModal()"
                                class="min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-2.5 sm:px-3 py-1.5 text-[11px] font-semibold text-red-600 transition hover:bg-red-100 cursor-pointer">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4.5 21V4.5m0 0c4.5-3 7.5 3 12 0v9c-4.5-3-7.5-3-12 0"/>
                            </svg>
                            <span class="hidden sm:inline">Laporkan Akun</span>
                            <span class="sm:hidden">Laporkan</span>
                        </button>

                        {{-- Indikator Komunitas Kampus --}}
                        <div class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold border border-slate-200 shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                            </svg>
                            <span>Mahasiswa Malang</span>
                        </div>
                    </div>
                </div>

                <template x-if="errorMessage">
                    <div class="mx-3.5 sm:mx-6 mt-2.5 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-700 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span x-text="errorMessage"></span>
                        </div>
                        <button type="button" @click="errorMessage = null" class="min-h-[36px] px-2 text-amber-800 hover:text-amber-950 text-xs font-bold ml-2 cursor-pointer">Tutup</button>
                    </div>
                </template>

                <template x-if="reportSuccessMessage">
                    <div class="mx-3.5 sm:mx-6 mt-2.5 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-700">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m5 12 4 4L19 6"/>
                            </svg>
                            <span x-text="reportSuccessMessage"></span>
                        </div>
                        <button type="button"
                                @click="reportSuccessMessage = null"
                                class="ml-3 font-semibold cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </template>

                <!-- Pinned Related Product Card (Barang Iklan yang Sedang Dibahas) -->
                <div class="mx-3.5 sm:mx-6 mt-2.5 px-3.5 py-2 bg-blue-50/70 border border-blue-200/80 rounded-xl flex items-center justify-between flex-shrink-0"
                     x-show="currentListing">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-bold text-slate-900 truncate" x-text="currentListing?.title"></h3>
                            <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-xs font-black text-blue-700"
                            x-text="'Rp ' + Number(currentListing?.price || 0).toLocaleString('id-ID')"></p>

                            <span
                                x-show="currentListing?.status"
                                class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                :class="{
                                    'bg-emerald-100 text-emerald-700': currentListing?.status === 'available',
                                    'bg-red-100 text-red-700': currentListing?.status === 'sold',
                                    'bg-amber-100 text-amber-700': currentListing?.status === 'lelang',
                                    'bg-slate-100 text-slate-700': !['available', 'sold', 'lelang'].includes(currentListing?.status)
                                }"
                                x-text="{
                                    available: 'Tersedia',
                                    sold: 'Terjual',
                                    lelang: 'Lelang',
                                    archived: 'Diarsipkan'
                                }[currentListing?.status] || currentListing?.status">
                            </span>
                        </div>
                        </div>
                    </div>
                   <template x-if="['available', 'lelang'].includes(currentListing?.status)">
                        <a :href="'/katalog/' + currentListing?.id"
                        class="text-xs font-bold text-blue-700 hover:underline">
                            Lihat Iklan
                        </a>
                    </template>

                    <template x-if="currentListing?.status === 'sold'">
                        <span class="text-xs font-bold text-red-500">
                            Iklan sudah terjual
                        </span>
                    </template>

                    <template x-if="currentListing?.status === 'archived'">
                        <span class="text-xs font-bold text-slate-600">
                            Iklan diarsipkan
                        </span>
                    </template>
                </div>

                <!-- Chat History Scroll Area -->
                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-3.5 sm:p-6 space-y-3.5 sm:space-y-4" x-ref="messageContainer">
                    <!-- Loading Indicator Saat Memuat Pesan -->
                    <div x-show="isLoadingMessages" class="flex items-center justify-center py-6">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">
                            <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Memuat riwayat obrolan...</span>
                        </div>
                    </div>

                    <div x-show="!isLoadingMessages" class="flex items-center justify-center my-1.5">
                        <span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-semibold tracking-wide">
                            Ruang Obrolan Komunitas Kampus
                        </span>
                    </div>

                    <div x-show="!isLoadingMessages && messages.length === 0" class="text-center py-8 space-y-2">
                        <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-slate-800">Belum ada pesan</p>
                        <p class="text-[11px] text-slate-600 max-w-xs mx-auto">Kirim pesan pertama atau ketuk tombol pesan cepat di bawah untuk memulai percakapan.</p>
                    </div>

                    <template x-for="msg in messages" :key="msg.id">
                        <div class="flex flex-col" :class="msg.sender === 'me' ? 'items-end ml-auto max-w-[85%] sm:max-w-md' : 'items-start max-w-[85%] sm:max-w-md'">
                            <div class="px-3.5 py-2.5 shadow-xs rounded-2xl break-words"
                                 :class="msg.sender === 'me' ? 'bg-blue-600 text-white rounded-tr-xs' : 'bg-slate-100 text-slate-900 rounded-tl-xs'">
                                <template x-if="msg.image_url">
                                    <img :src="msg.image_url"
                                        alt="Foto dalam pesan"
                                        class="max-w-full max-h-64 rounded-lg object-contain mb-2 cursor-pointer"
                                        @click="window.open(msg.image_url, '_blank')">
                                </template>

                                <p x-show="msg.text"
                                   class="text-xs sm:text-sm leading-relaxed whitespace-pre-wrap"
                                   x-text="msg.text"></p>
                                <div class="flex items-center justify-end gap-1 mt-1 text-[10px]" 
                                     :class="msg.sender === 'me' ? 'text-blue-100' : 'text-slate-600'">
                                    <span x-text="msg.time"></span>

                                    <template x-if="msg.sender === 'me'">
                                        <span class="inline-flex items-center">
                                            <template x-if="msg.is_pending">
                                                <svg class="w-3 h-3 text-blue-100 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                            </template>
                                            <template x-if="!msg.is_pending && msg.is_read">
                                                <svg class="w-3.5 h-3.5 text-blue-100" fill="none" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7m-14 4l4 4L19 7"/>
                                                </svg>
                                            </template>
                                            <template x-if="!msg.is_pending && !msg.is_read">
                                                <svg class="w-3 h-3 text-blue-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </template>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <template x-if="msg.is_failed">
                                <span class="text-[11px] text-red-600 font-semibold mt-0.5">Gagal terkirim. Periksa koneksi internet.</span>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Pemberitahuan Akun Diblokir -->
                <div x-show="activeRoom?.is_blocked"
                     class="mx-3.5 sm:mx-6 mb-3 rounded-xl border p-4"
                     :class="activeRoom?.block_type === 'permanent' ? 'border-red-200 bg-red-50' : 'border-amber-200 bg-amber-50'">

                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg"
                             :class="activeRoom?.block_type === 'permanent' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600'">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 9v3m0 4h.01M10.29 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                        </div>

                        <div>
                            <template x-if="activeRoom?.block_type === 'permanent'">
                                <div>
                                    <h3 class="text-sm font-bold text-red-800">Akun Diblokir Permanen</h3>
                                    <p class="mt-1 text-xs leading-relaxed text-red-700">
                                        Akun ini telah diblokir secara permanen oleh admin Lungsur.in karena melanggar ketentuan penggunaan platform. Demi menjaga keamanan komunitas, percakapan ini tidak dapat dilanjutkan.
                                    </p>
                                </div>
                            </template>

                            <template x-if="activeRoom?.block_type === 'temporary'">
                                <div>
                                    <h3 class="text-sm font-bold text-amber-800">Akun Diblokir Sementara</h3>
                                    <p class="mt-1 text-xs leading-relaxed text-amber-700">
                                        Akun ini sedang diblokir sementara oleh admin Lungsur.in karena melanggar ketentuan penggunaan platform. Percakapan tidak dapat dilanjutkan selama masa pemblokiran berlangsung.
                                    </p>
                                    <p class="mt-2 text-xs font-semibold text-amber-800">
                                        Masa pemblokiran berakhir:
                                        <span x-text="activeRoom?.ban_expires_at ? new Date(activeRoom.ban_expires_at).toLocaleString('id-ID') : '-'"></span>
                                    </p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Pemberitahuan Obrolan Dikunci (Lelang Tutup / Iklan Diarsipkan) -->
                <div x-show="currentListing?.chat_locked && !activeRoom?.is_blocked"
                     x-cloak
                     class="mx-3.5 sm:mx-6 mb-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Obrolan Dinonaktifkan</h3>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600"
                               x-text="currentListing?.chat_lock_reason || 'Sesi lelang telah ditutup atau iklan telah diarsipkan.'"></p>
                        </div>
                    </div>
                </div>

                <!-- Quick Reply Bar -->
                <div x-show="!activeRoom?.is_blocked && !currentListing?.chat_locked" class="px-3.5 sm:px-6 py-1.5 flex items-center gap-2 overflow-x-auto no-scrollbar border-t border-slate-100 flex-shrink-0">
                    <span class="text-[11px] font-bold text-slate-600 shrink-0">Pesan Cepat:</span>
                    @if(auth()->user()?->isSeller())
                        <button type="button" 
                                @click="sendQuickReply('Halo kak, barangnya masih ada dan siap COD ya!')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Masih tersedia
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Untuk COD bisa di area kampus ya kak, mau ketemuan jam berapa?')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Info lokasi COD
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Boleh nego tipis kak, silakan ajukan penawarannya ya.')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Boleh nego tipis
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Kondisi barang masih bagus dan terawat kak, silakan cek ya.')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Kondisi terawat
                        </button>
                    @else
                        <button type="button" 
                                @click="sendQuickReply('Halo kak, apakah barang ini masih ada?')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Barang masih ada?
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Untuk lokasi kos / area kampusnya di mana ya kak?')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Lokasi area mana?
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Halo, boleh nego tipis nggak kak?')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Boleh nego tipis?
                        </button>
                        <button type="button" 
                                @click="sendQuickReply('Boleh minta foto kondisi aslinya kak?')" 
                                class="min-h-[36px] px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-full transition flex-shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Minta foto asli
                        </button>
                    @endif
                </div>

                <!-- Chat Input Form -->
                <div x-show="!activeRoom?.is_blocked && !currentListing?.chat_locked" class="p-3 sm:p-4 bg-white border-t border-slate-100 flex-shrink-0">
                    <div x-show="imagePreview" class="mb-2">
                        <div class="relative inline-block">
                            <img :src="imagePreview"
                                 alt="Preview foto"
                                 class="w-20 h-20 object-cover rounded-lg border border-slate-200">
                            <button type="button"
                                    @click="removeSelectedImage()"
                                    class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center cursor-pointer">
                                &times;
                            </button>
                        </div>
                    </div>

                    <form @submit.prevent="sendMessage()" class="flex items-end gap-2">
                        <input type="file"
                               x-ref="imageInput"
                               accept="image/jpeg,image/png,image/jpg,image/webp"
                               @change="handleImageSelect($event)"
                               class="hidden">

                        <button type="button"
                                @click="$refs.imageInput.click()"
                                :disabled="isSending"
                                class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center flex-shrink-0 cursor-pointer"
                                title="Pilih foto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>
                        </button>

                        <div class="flex-1 min-w-0">
                            <textarea x-ref="messageInput"
                                      x-model="newMessage"
                                      rows="1"
                                      :disabled="isSending"
                                      @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px';"
                                      @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); sendMessage(); }"
                                      aria-label="Tulis pesan obrolan"
                                      placeholder="Tulis pesan..."
                                      class="block w-full min-h-[44px] max-h-32 px-4 py-2.5 text-base sm:text-sm leading-relaxed bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/25 transition resize-none overflow-y-auto break-words [overflow-wrap:anywhere]"></textarea>
                        </div>

                        <button type="submit"
                                :disabled="(!newMessage.trim() && !selectedImage) || isSending"
                                class="w-11 h-11 text-white rounded-xl flex items-center justify-center flex-shrink-0 transition"
                                :class="(!newMessage.trim() && !selectedImage) || isSending ? 'opacity-50 cursor-not-allowed bg-slate-300' : 'bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 cursor-pointer'"
                                aria-label="Kirim Pesan">
                            <svg class="w-4 h-4 translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/>
                            </svg>
                        </button>
                    </form>
                </div>

            </div>

        </section>

    </div>

    <!-- MODAL LAPORKAN AKUN -->
    <div x-show="showReportModal"
        x-transition.opacity
        style="display: none;"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4"
        @click.self="closeReportModal()"
        @keydown.escape.window="closeReportModal()">

        <div x-transition.scale
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- Header Modal -->
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">

                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        Laporkan Akun
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        Laporkan pengguna yang melakukan pelanggaran.
                    </p>
                </div>

                <button type="button"
                        @click="closeReportModal()"
                        :disabled="isSubmittingReport"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">

                    <svg class="h-5 w-5" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Form Modal -->
            <form @submit.prevent="submitAccountReport()"
                class="space-y-5 p-6">

                <!-- Akun yang Dilaporkan -->
                <div>
                    <label class="mb-2 block text-xs font-semibold text-slate-700">
                        Akun yang Dilaporkan
                    </label>

                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">

                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-800 text-sm font-bold text-white"
                            x-text="activeRoom?.initials">
                        </div>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800"
                            x-text="activeRoom?.name">
                            </p>

                            <p class="text-[11px] text-slate-500">
                                Lawan bicara
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Alasan Laporan -->
                <div>
                    <label for="report_reason"
                        class="mb-2 block text-xs font-semibold text-slate-700">
                        Alasan Laporan <span class="text-red-500">*</span>
                    </label>

                    <select id="report_reason"
                            x-model="reportReason"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">

                        <option value="" disabled selected hidden>Pilih alasan laporan</option>
                        <option value="Penipuan">Penipuan</option>
                        <option value="Spam">Spam</option>
                        <option value="Pelecehan atau kata-kata kasar">Pelecehan atau kata-kata kasar</option>
                        <option value="Ancaman atau intimidasi">Ancaman atau intimidasi</option>
                        <option value="Perilaku mencurigakan">Perilaku mencurigakan</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <!-- Detail Laporan -->
                <div>
                    <label for="report_details"
                        class="mb-2 block text-xs font-semibold text-slate-700">
                        Detail Laporan
                        <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>

                    <textarea id="report_details"
                            x-model="reportDetails"
                            rows="4"
                            maxlength="1000"
                            class="w-full resize-none rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </textarea>

                    <p class="mt-1 text-right text-[10px] text-slate-400"
                    x-text="reportDetails.length + '/1000 karakter'">
                    </p>
                </div>

                <!-- Informasi Bukti -->
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-3">
                    <p class="text-xs leading-relaxed text-blue-700">
                        Riwayat percakapan terkait akan digunakan sebagai bukti pendukung pemeriksaan laporan oleh admin.
                    </p>
                </div>

                <!-- Error -->
                <template x-if="reportErrorMessage">
                    <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs text-red-700"
                        x-text="reportErrorMessage">
                    </div>
                </template>

                <!-- Tombol -->
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">

                    <button type="button"
                            @click="closeReportModal()"
                            :disabled="isSubmittingReport"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-50">
                        Batal
                    </button>

                    <button type="submit"
                            :disabled="!reportReason || isSubmittingReport"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">

                        <svg x-show="isSubmittingReport"
                            class="h-4 w-4 animate-spin"
                            fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8v8H4z"/>
                        </svg>

                        <span x-text="isSubmittingReport ? 'Mengirim...' : 'Kirim Laporan'"></span>
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>

<script>
function chatApp(initialListing = null, currentUser = null) {
    return {
        currentUser: currentUser || { id: null, name: '', campus: '', is_verified: true },
        currentListing: initialListing || null,
        activeRoom: null,
        chatRooms: [],
        messages: [],
        searchQuery: '',
        newMessage: '',
        selectedImage: null,
        imagePreview: null,
        isLoadingRooms: true,
        isLoadingMessages: false,
        isSending: false,
        errorMessage: null,
        showReportModal: false,
        reportReason: '',
        reportDetails: '',
        reportErrorMessage: null,
        reportSuccessMessage: null,
        isSubmittingReport: false,
        pollTimer: null,

        get csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },

        get filteredRooms() {
            if (!this.searchQuery.trim()) return this.chatRooms;
            const q = this.searchQuery.toLowerCase();
            return this.chatRooms.filter(room => 
                (room.name && room.name.toLowerCase().includes(q)) ||
                (room.listing && room.listing.title && room.listing.title.toLowerCase().includes(q)) ||
                (room.last_message && room.last_message.toLowerCase().includes(q))
            );
        },

        getInitials(name) {
            if (!name) return 'U';
            const parts = name.trim().split(/\s+/);
            if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
            return (parts[0][0] + parts[1][0]).toUpperCase();
        },

        formatTime(dateString) {
            if (!dateString) return '';
            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) return dateString;

                const now = new Date();
                const diffMs = now - date;
                const diffSec = Math.floor(diffMs / 1000);
                const diffMin = Math.floor(diffSec / 60);
                const diffHour = Math.floor(diffMin / 60);
                const diffDay = Math.floor(diffHour / 24);

                if (diffSec < 60) return 'Baru saja';
                if (diffMin < 60) return `${diffMin} mnt lalu`;
                if (diffHour < 24 && date.getDate() === now.getDate()) {
                    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');
                }
                if (diffDay === 1 || (diffDay < 2 && date.getDate() === now.getDate() - 1)) {
                    return 'Kemarin';
                }
                if (diffDay < 7) {
                    const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                    return days[date.getDay()];
                }
                return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            } catch (e) {
                return '';
            }
        },

        formatClock(dateString) {
            if (!dateString) return '';
            try {
                const date = new Date(dateString);
                return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');
            } catch (e) {
                return '';
            }
        },

        async initChat() {
            await this.loadConversations();

            if (this.currentListing) {
                await this.handleListingInitiation();
            }

            this.startPolling();
        },

        openReportModal() {
            this.reportReason = '';
            this.reportDetails = '';
            this.reportErrorMessage = null;
            this.showReportModal = true;
        },

        closeReportModal() {
            if (this.isSubmittingReport) return;

            this.showReportModal = false;
            this.reportErrorMessage = null;
        },

        async submitAccountReport() {
            if (!this.activeRoom || !this.reportReason || this.isSubmittingReport) {
                return;
            }

            this.isSubmittingReport = true;
            this.reportErrorMessage = null;

            try {
                const response = await fetch(
                    `/chat/api/conversations/${this.activeRoom.id}/report`,
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken
                        },
                        body: JSON.stringify({
                            reason: this.reportReason,
                            details: this.reportDetails.trim() || null
                        })
                    }
                );

                const json = await response.json();

                if (response.status === 401) {
                    window.location.href = '/login';
                    return;
                }

                if (!response.ok || json.status !== 'success') {
                    this.reportErrorMessage = json.message || 'Laporan gagal dikirim.';
                    return;
                }

                this.showReportModal = false;
                this.reportReason = '';
                this.reportDetails = '';
                this.reportSuccessMessage = json.message;

            } catch (error) {
                console.error('Gagal mengirim laporan akun:', error);
                this.reportErrorMessage = 'Terjadi kesalahan koneksi. Silakan coba kembali.';
            } finally {
                this.isSubmittingReport = false;
            }
        },

        async handleListingInitiation() {
            if (!this.currentListing) return;

            if (this.currentUser && this.currentUser.id && this.currentListing.user_id === this.currentUser.id) {
                this.errorMessage = 'Anda tidak dapat mengirim pesan pada barang jualan Anda sendiri.';
                return;
            }

            const existingRoom = this.chatRooms.find(r => r.listing && r.listing.id === this.currentListing.id);
            if (existingRoom) {
                await this.selectRoom(existingRoom);
                return;
            }

            try {
                const res = await fetch('/chat/api/conversations', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    },
                    body: JSON.stringify({
                        listing_id: this.currentListing.id
                    })
                });

                const json = await res.json();
                if (res.ok && json.status === 'success') {
                    await this.loadConversations(true);
                    const newRoom = this.chatRooms.find(r => r.id === json.data.conversation_id);
                    if (newRoom) {
                        await this.selectRoom(newRoom);
                    }
                } else if (json.message) {
                    this.errorMessage = json.message;
                }
            } catch (err) {
                console.error('Gagal memulai percakapan:', err);
            }
        },

        async loadConversations(isSilent = false) {
            if (!isSilent) this.isLoadingRooms = true;
            try {
                const res = await fetch('/chat/api/conversations', {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (res.status === 401) {
                    window.location.href = '/login';
                    return;
                }

                const json = await res.json();
                if (json.status === 'success' && Array.isArray(json.data)) {
                    this.chatRooms = json.data.map(item => {
                        const interlocutorName = item.interlocutor?.name || 'Mahasiswa Lungsur';
                        return {
                            id: item.id,
                            name: interlocutorName,
                            initials: this.getInitials(interlocutorName),
                            avatar_url: item.interlocutor?.avatar_url || null,
                            campus: item.interlocutor?.campus || '',
                            statusText: item.interlocutor?.campus ? `Mahasiswa · ${item.interlocutor.campus}` : 'Mahasiswa Malang',
                            time: this.formatTime(item.last_message_at),
                            last_message: item.latest_message ? item.latest_message.message_text : 'Percakapan baru dibuat',
                            unread_count: item.unread_count || 0,
                            is_online: true,
                            is_blocked: item.interlocutor?.is_blocked === true,
                            block_type: item.interlocutor?.block_type || null,
                            ban_expires_at: item.interlocutor?.ban_expires_at || null,
                            listing: item.listing || null,
                            raw: item
                        };
                    });

                    this.updateNavbarBadge();
                }
            } catch (err) {
                console.error('Gagal memuat percakapan:', err);
            } finally {
                if (!isSilent) this.isLoadingRooms = false;
            }
        },

        async selectRoom(room) {
            this.activeRoom = room;
            this.currentListing = room.listing || this.currentListing;
            this.errorMessage = null;
            this.isLoadingMessages = true;

            room.unread_count = 0;
            this.updateNavbarBadge();

            try {
                const res = await fetch(`/chat/api/conversations/${room.id}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    if (json.data.interlocutor) {
                            this.activeRoom.avatar_url = json.data.interlocutor.avatar_url || this.activeRoom.avatar_url || null;
                            this.activeRoom.is_blocked = json.data.interlocutor.is_blocked === true;
                            this.activeRoom.block_type = json.data.interlocutor.block_type || null;
                            this.activeRoom.ban_expires_at = json.data.interlocutor.ban_expires_at || null;
                        }
                    if (json.data.listing) {
                        this.currentListing = json.data.listing;
                    }
                    if (Array.isArray(json.data.messages)) {
                        this.messages = json.data.messages.map(m => ({
                            id: m.id,
                            sender: (m.sender && m.sender.id === this.currentUser.id) ? 'me' : 'other',
                            sender_name: m.sender?.name || '',
                            type: m.image_url ? 'image' : 'text',
                            text: m.message_text || '',
                            image_url: m.image_url || null,
                            time: this.formatClock(m.created_at),
                            is_read: m.is_read
                        }));
                    }
                }
            } catch (err) {
                console.error('Gagal memuat pesan:', err);
            } finally {
                this.isLoadingMessages = false;
                this.scrollToBottom();
            }
        },

        async sendMessage() {
            if ((!this.newMessage.trim() && !this.selectedImage) || !this.activeRoom || this.isSending || this.activeRoom.is_blocked || this.currentListing?.chat_locked) return;
            if (this.sendCooldownUntil && Date.now() < this.sendCooldownUntil) {
                const waitSec = Math.max(1, Math.ceil((this.sendCooldownUntil - Date.now()) / 1000));
                this.errorMessage = `Tunggu ${waitSec} detik sebelum mengirim pesan berikutnya.`;
                return;
            }

            const text = this.newMessage.trim();
            const image = this.selectedImage;
            const preview = this.imagePreview;
            const roomId = this.activeRoom.id;

            this.isSending = true;
            this.errorMessage = null;

            const formData = new FormData();
            formData.append('message_text', text);

            if (image) {
                formData.append('image', image);
            }

            const tempId = 'temp-' + Date.now();

            this.messages.push({
                id: tempId,
                sender: 'me',
                sender_name: this.currentUser.name,
                type: image ? 'image' : 'text',
                text: text,
                image_url: preview,
                time: this.formatClock(new Date().toISOString()),
                is_pending: true,
                is_read: false
            });

            this.activeRoom.last_message = text || 'Foto';
            this.activeRoom.time = 'Baru saja';
            this.scrollToBottom();

            try {
                const res = await fetch(`/chat/api/conversations/${roomId}/messages`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    },
                    body: formData
                });

                const json = await res.json();

                if (res.ok && json.status === 'success' && json.data) {
                    const idx = this.messages.findIndex(m => m.id === tempId);

                    if (idx !== -1) {
                        this.messages[idx] = {
                            id: json.data.id,
                            sender: 'me',
                            sender_name: this.currentUser.name,
                            type: json.data.image_url ? 'image' : 'text',
                            text: json.data.message_text || '',
                            image_url: json.data.image_url,
                            time: this.formatClock(json.data.created_at),
                            is_read: json.data.is_read,
                            is_pending: false
                        };
                    }

                    this.newMessage = '';
                    if (this.$refs.messageInput) {
                        this.$refs.messageInput.style.height = 'auto';
                    }
                    this.removeSelectedImage();
                    this.sendCooldownUntil = Date.now() + 1800;
                } else {
                    const idx = this.messages.findIndex(m => m.id === tempId);

                    if (idx !== -1) {
                        this.messages.splice(idx, 1);
                    }

                    if (res.status === 429) {
                        this.sendCooldownUntil = Date.now() + ((json.retry_after || 3) * 1000);
                    }

                    if (json.chat_locked && this.currentListing) {
                        this.currentListing.chat_locked = true;
                        this.currentListing.chat_lock_reason = json.message || 'Obrolan telah dikunci.';
                    }

                    this.errorMessage = json.message || 'Gagal mengirim pesan.';
                }
            } catch (err) {
                console.error('Error saat kirim pesan:', err);

                const idx = this.messages.findIndex(m => m.id === tempId);

                if (idx !== -1) {
                    this.messages.splice(idx, 1);
                }

                this.errorMessage = 'Terjadi kendala koneksi saat mengirim pesan.';
            } finally {
                this.isSending = false;
                this.scrollToBottom();
            }
        },

        handleImageSelect(event) {
        const file = event.target.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/jpg',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Format foto harus JPG, JPEG, PNG, atau WEBP.');
            event.target.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran foto maksimal 2 MB.');
            event.target.value = '';
            return;
        }

        this.selectedImage = file;

        if (this.imagePreview) {
            URL.revokeObjectURL(this.imagePreview);
        }

        this.imagePreview = URL.createObjectURL(file);
    },

    removeSelectedImage() {
        if (this.imagePreview) {
            URL.revokeObjectURL(this.imagePreview);
        }

        this.selectedImage = null;
        this.imagePreview = null;

        if (this.$refs.imageInput) {
            this.$refs.imageInput.value = '';
        }
    },

        sendQuickReply(text) {
            this.newMessage = text;
            this.sendMessage();
        },

        startPolling() {
            if (this.pollTimer) clearInterval(this.pollTimer);
            this.pollTimer = setInterval(async () => {
                if (document.hidden) return;

                if (this.activeRoom && !this.isLoadingMessages && !this.isSending) {
                    await this.pollMessages();
                }

                await this.loadConversations(true);
            }, 4000);
        },

        async pollMessages() {
            if (!this.activeRoom) return;
            try {
                const res = await fetch(`/chat/api/conversations/${this.activeRoom.id}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                if (json.status === 'success' && json.data && Array.isArray(json.data.messages)) {
                    if (json.data.interlocutor && this.activeRoom) {
                        this.activeRoom.is_blocked = json.data.interlocutor.is_blocked === true;
                        this.activeRoom.block_type = json.data.interlocutor.block_type || null;
                        this.activeRoom.ban_expires_at = json.data.interlocutor.ban_expires_at || null;
                    }
                    const serverMessages = json.data.messages;
                    if (serverMessages.length !== this.messages.length) {
                        const wasAtBottom = this.isScrolledToBottom();
                        this.messages = serverMessages.map(m => ({
                            id: m.id,
                            sender: (m.sender && m.sender.id === this.currentUser.id) ? 'me' : 'other',
                            sender_name: m.sender?.name || '',
                            type: m.image_url ? 'image' : 'text',
                            text: m.message_text || '',
                            image_url: m.image_url || null,
                            time: this.formatClock(m.created_at),
                            is_read: m.is_read
                        }));

                        if (wasAtBottom) {
                            this.scrollToBottom();
                        }
                    }
                }
            } catch (e) {
            }
        },

        isScrolledToBottom() {
            const container = this.$refs.messageContainer;
            if (!container) return true;
            return container.scrollHeight - container.scrollTop - container.clientHeight < 120;
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.messageContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        updateNavbarBadge() {
            const totalUnread = this.chatRooms.reduce((sum, room) => sum + (room.unread_count || 0), 0);
            const badges = document.querySelectorAll('#navbar-unread-badge, .navbar-unread-badge-mobile');
            badges.forEach(badgeEl => {
                if (totalUnread > 0) {
                    badgeEl.innerText = totalUnread > 99 ? '99+' : totalUnread;
                    badgeEl.classList.remove('hidden', 'd-none');
                } else {
                    badgeEl.classList.add('hidden');
                }
            });
        }
    };
}
</script>
@endsection