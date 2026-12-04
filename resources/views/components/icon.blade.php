@props([
    'name',
    'class' => 'w-5 h-5',
])

@switch($name)
    {{-- Home / Beranda (matching user uploaded house icon) --}}
    @case('home')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12.64 3.22a1 1 0 0 0-1.28 0L8 6.02V4.75A.75.75 0 0 0 7.25 4h-1.5a.75.75 0 0 0-.75.75v3.77L2.36 10.7a1 1 0 1 0 1.28 1.54L12 5.3l8.36 6.94a1 1 0 1 0 1.28-1.54l-9-7.48Z"/>
            <path d="M5 12.15V19.5A1.5 1.5 0 0 0 6.5 21h3.25a.75.75 0 0 0 .75-.75V16a1.5 1.5 0 0 1 3 0v4.25a.75.75 0 0 0 .75.75h3.25a1.5 1.5 0 0 0 1.5-1.5v-7.35L12 6.35l-7 5.8Z"/>
        </svg>
        @break

    {{-- Katalog / Catalog (matching user uploaded open book with shirt & picture) --}}
    @case('catalog')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M5.2 4.3a.6.6 0 0 0-.8.56v1.45c1.82.22 3.8.85 5.45 1.83V6.9C8.34 5.75 6.8 4.82 5.2 4.3Zm13.6 0c-1.6.52-3.14 1.45-4.65 2.6v1.24c1.65-.98 3.63-1.6 5.45-1.83V4.86a.6.6 0 0 0-.8-.56Z"/>
            <path fill-rule="evenodd" clip-rule="evenodd" d="M2.5 8.1a.6.6 0 0 1 .6-.6c2.88 0 5.75.74 8.2 2.24V20.5a.6.6 0 0 1-.95.48c-2.25-1.62-4.8-2.28-7.25-2.28a.6.6 0 0 1-.6-.6V8.1Zm2.3 2.55 1.6-.65a.6.6 0 0 1 .48 0l.42.19a.9.9 0 0 0 .7 0l.42-.19a.6.6 0 0 1 .48 0l1.6.65a.6.6 0 0 1 .34.76l-.48 1.2a.6.6 0 0 1-.76.34l-.5-.18v2.63a.6.6 0 0 1-.6.6H6.2a.6.6 0 0 1-.6-.6v-2.63l-.5.18a.6.6 0 0 1-.76-.34l-.48-1.2a.6.6 0 0 1 .34-.76Z"/>
            <path fill-rule="evenodd" clip-rule="evenodd" d="M12.7 9.74c2.45-1.5 5.32-2.24 8.2-2.24a.6.6 0 0 1 .6.6v10a.6.6 0 0 1-.6.6c-2.45 0-5 .66-7.25 2.28a.6.6 0 0 1-.95-.48V9.74Zm1.9.7a.6.6 0 0 0-.4.56v4.6a.6.6 0 0 0 .77.57c1.45-.44 3.05-.67 4.63-.67a.6.6 0 0 0 .6-.6v-4.9a.6.6 0 0 0-.65-.6c-1.7.15-3.38.5-4.95 1.04Zm.8 4.21v-3.25c1.18-.35 2.4-.58 3.6-.7v3.63c-1.23.04-2.45.16-3.6.32Zm-.8 2.22a.6.6 0 0 1 .45-.58 14.3 14.3 0 0 1 4.55-.49.6.6 0 0 1 0 1.2 13.1 13.1 0 0 0-4.27.45.6.6 0 0 1-.73-.58Zm0 1.65a.6.6 0 0 1 .45-.58 14.3 14.3 0 0 1 4.55-.49.6.6 0 0 1 0 1.2 13.1 13.1 0 0 0-4.27.45.6.6 0 0 1-.73-.58Z"/>
            <circle cx="17.2" cy="12.2" r="0.85"/>
        </svg>
        @break

    {{-- Lelang / Gavel (matching user uploaded gavel icon) --}}
    @case('gavel')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <rect x="7.8" y="4.2" width="3.2" height="7.6" rx="1.6" transform="rotate(45 9.4 8)"/>
            <rect x="14.2" y="10.6" width="3.2" height="7.6" rx="1.6" transform="rotate(45 15.8 14.4)"/>
            <rect x="10.5" y="7.5" width="4.4" height="5.6" rx="0.7" transform="rotate(45 12.7 10.3)"/>
            <path d="M9.6 12.4 4.2 17.8a1.7 1.7 0 0 0 2.4 2.4l5.4-5.4-2.4-2.4Z"/>
            <rect x="11" y="19.5" width="10" height="2" rx="1"/>
        </svg>
        @break

    {{-- Chat / Obrolan (matching user uploaded double speech bubbles with 3 dots) --}}
    @case('chat')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M3 9.5C3 6.46 5.69 4 9 4h4c3.31 0 6 2.46 6 5.5S16.31 15 13 15H8.3l-3.05 1.52a.6.6 0 0 1-.82-.74l.66-1.97C3.8 12.82 3 11.26 3 9.5Zm4.5 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm3.5 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm3.5 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z"/>
            <path d="M19.85 9.95A7.05 7.05 0 0 1 20.5 13c0 1.48-.53 2.84-1.42 3.9l.56 1.66a.55.55 0 0 1-.75.68L16.3 18H12c-1.85 0-3.5-.76-4.6-1.95h5.6c3.92 0 7.1-2.8 7.1-6.1Z"/>
        </svg>
        @break

    {{-- Search / Pencarian (matching user uploaded magnifying glass) --}}
    @case('search')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M10.25 3a7.25 7.25 0 1 0 4.53 12.9l1.07 1.07 3.72 3.72a1.1 1.1 0 0 0 1.56-1.56l-3.72-3.72-1.07-1.07A7.25 7.25 0 0 0 10.25 3Zm-5.5 7.25a5.5 5.5 0 1 1 11 0 5.5 5.5 0 0 1-11 0Z"/>
            <path d="M10.25 6a4.25 4.25 0 1 0 0 8.5 4.25 4.25 0 0 0 0-8.5Zm0 1.35a.65.65 0 0 1 0-1.3c1.66 0 3 1.34 3 3a.65.65 0 1 1-1.3 0 1.7 1.7 0 0 0-1.7-1.7Z"/>
        </svg>
        @break

    {{-- Bell / Notifikasi (matching user uploaded bell icon) --}}
    @case('bell')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2.5a1.5 1.5 0 0 0-1.5 1.5v.35A6.01 6.01 0 0 0 6 10.2v3.3c0 1.25-.62 2.42-1.66 3.12a.9.9 0 0 0 .5 1.65h14.32a.9.9 0 0 0 .5-1.65A3.75 3.75 0 0 1 18 13.5v-3.3a6.01 6.01 0 0 0-4.5-5.85V4A1.5 1.5 0 0 0 12 2.5Z"/>
            <path d="M9.5 19.5a2.5 2.5 0 0 0 5 0h-5Z"/>
        </svg>
        @break

    {{-- Wanted Ads / Cari Barang (matching user uploaded magnifying glass with box) --}}
    @case('wanted')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M10.25 2.5a7.75 7.75 0 1 0 4.86 13.78l4.71 4.71a1.2 1.2 0 0 0 1.7-1.7l-4.71-4.71A7.75 7.75 0 0 0 10.25 2.5ZM4.3 10.25a5.95 5.95 0 1 1 11.9 0 5.95 5.95 0 0 1-11.9 0Z"/>
            <path d="M10.25 6.45 6.6 8.1v3.75l3.65 1.75 3.65-1.75V8.1l-3.65-1.65Zm0 .9 2.38 1.07-.86.4-2.38-1.08.86-.39Zm-2.75 1.4 2.35 1.06v2.75l-2.35-1.12V8.75Zm5.5 0v2.69l-2.35 1.12V9.81l.9-.41v1.05l.7-.32V9.08l.75-.33Z"/>
        </svg>
        @break

    {{-- Dagangan Saya / Store --}}
    @case('store')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 9l1.5-5h15L21 9"/>
            <path d="M4 9v10a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V9"/>
            <path d="M9 20v-6h6v6"/>
        </svg>
        @break

    {{-- Plus / Tambah --}}
    @case('plus')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
        </svg>
        @break

    {{-- Switch Mode --}}
    @case('switch')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M8 7h12m0 0-4-4m4 4-4 4m0 6H4m0 0 4 4m-4-4 4-4"/>
        </svg>
        @break

    {{-- Dashboard Grid --}}
    @case('dashboard')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7" rx="1.5"/>
            <rect x="14" y="3" width="7" height="7" rx="1.5"/>
            <rect x="14" y="14" width="7" height="7" rx="1.5"/>
            <rect x="3" y="14" width="7" height="7" rx="1.5"/>
        </svg>
        @break

    {{-- Logout --}}
    @case('logout')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        @break

    {{-- Login --}}
    @case('login')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
            <polyline points="10 17 15 12 10 7"/>
            <line x1="15" y1="12" x2="3" y2="12"/>
        </svg>
        @break

    {{-- Register / User Plus --}}
    @case('user-plus')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="8.5" cy="7" r="4"/>
            <line x1="20" y1="8" x2="20" y2="14"/>
            <line x1="23" y1="11" x2="17" y2="11"/>
        </svg>
        @break

    {{-- Admin / Chart --}}
    @case('chart')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="20" x2="18" y2="10"/>
            <line x1="12" y1="20" x2="12" y2="4"/>
            <line x1="6" y1="20" x2="6" y2="14"/>
        </svg>
        @break

    {{-- Admin / Shield --}}
    @case('shield')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            <path d="m9 12 2 2 4-4"/>
        </svg>
        @break

    {{-- Bolt / Boost Rocket (matching user uploaded rocket silhouette) --}}
    @case('bolt')
    @case('rocket')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M20.3 3.7a1 1 0 0 0-1.15-.2c-4.35.63-7.95 2.52-10.37 5.34-.22.25-.42.51-.6.78l-2.37-.3a1.2 1.2 0 0 0-1.08.45L2.9 12.1a.9.9 0 0 0 .35 1.38l2.53 1.15.65.65-1.1 1.1a.85.85 0 0 0 0 1.2l1.09 1.09a.85.85 0 0 0 1.2 0l1.1-1.1.65.65 1.15 2.53a.9.9 0 0 0 1.38.35l2.33-1.83a1.2 1.2 0 0 0 .45-1.08l-.3-2.37c.27-.18.53-.38.78-.6 2.82-2.42 4.71-6.02 5.34-10.37a1 1 0 0 0-.2-1.15Zm-5.15 5.15a2.1 2.1 0 1 1-2.97 2.97 2.1 2.1 0 0 1 2.97-2.97Z"/>
            <path d="M5.6 17.5a.9.9 0 0 1 1.27 1.27l-2.1 2.1a.9.9 0 1 1-1.27-1.27l2.1-2.1ZM4.1 15.2a.85.85 0 0 1 1.2 1.2l-1.5 1.5a.85.85 0 1 1-1.2-1.2l1.5-1.5ZM7.9 19a.85.85 0 0 1 1.2 1.2l-1.5 1.5a.85.85 0 1 1-1.2-1.2l1.5-1.5Z"/>
        </svg>
        @break

    {{-- Flag / Report --}}
    @case('flag')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/>
            <line x1="4" y1="22" x2="4" y2="15"/>
        </svg>
        @break

    {{-- Ban --}}
    @case('ban')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
        </svg>
        @break

    {{-- Inbox / Empty --}}
    @case('inbox')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/>
            <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
        </svg>
        @break

    {{-- Check --}}
    @case('check')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="20 6 9 17 4 12"/>
        </svg>
        @break

    {{-- Close / X --}}
    @case('x')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"/>
            <line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
        @break

    {{-- Camera --}}
    @case('camera')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
            <circle cx="12" cy="13" r="4"/>
        </svg>
        @break

    {{-- Package --}}
    @case('package')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16.5 9.4 7.5 4.21"/>
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
            <line x1="12" y1="22.08" x2="12" y2="12"/>
        </svg>
        @break

    {{-- Wallet --}}
    @case('wallet')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/>
            <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>
            <path d="M18 12a2 2 0 0 0 0 4h4v-4z"/>
        </svg>
        @break

    {{-- Graduation --}}
    @case('graduation')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
        </svg>
        @break

    {{-- Thumbs Up / Pilihan & Boost (matching user uploaded silhouette) --}}
    @case('thumbs-up')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <rect x="6" y="4" width="3.8" height="16" rx="1.9"/>
            <rect x="6" y="10" width="6.5" height="10" rx="2"/>
            <rect x="13.5" y="10" width="5.6" height="2.3" rx="1.15"/>
            <rect x="13.5" y="13" width="6.2" height="2.3" rx="1.15"/>
            <rect x="13.5" y="16" width="5.4" height="2.3" rx="1.15"/>
            <rect x="13.5" y="18.8" width="4.6" height="2.2" rx="1.1"/>
        </svg>
        @break

    {{-- User / Pembeli --}}
    @case('user')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
        </svg>
        @break
@endswitch
