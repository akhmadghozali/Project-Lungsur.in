@props(['amount' => 5000, 'accent' => 'amber'])

@php
    $accentBorder = $accent === 'emerald' ? 'border-emerald-200/80' : 'border-amber-200/80';
    $accentBtn = $accent === 'emerald'
        ? 'bg-emerald-700 hover:bg-emerald-800 focus-visible:outline-emerald-700'
        : 'bg-amber-600 hover:bg-amber-700 focus-visible:outline-amber-600';
    $qrisUid = 'qris-box-' . uniqid();
    $qrisImageUrl = asset('images/qris-static.jpg');
@endphp

@once
    <script>
        window.qrisBoxComponent = window.qrisBoxComponent || function (config) {
            return {
                amount: Number(config.amount || 5000),
                imageUrl: config.imageUrl,
                downloading: false,
                downloadMessage: '',
                downloadFailed: false,

                formatRupiah(value) {
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                },

                triggerAnchorDownload(href, filename) {
                    const link = document.createElement('a');
                    link.href = href;
                    link.download = filename;
                    link.rel = 'noopener';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                },

                async downloadQrisImage() {
                    if (this.downloading) return;
                    this.downloading = true;
                    this.downloadMessage = '';
                    this.downloadFailed = false;

                    const filename = 'QRIS-Lungsurin-' + this.amount + '.png';

                    try {
                        const img = await new Promise((resolve, reject) => {
                            const loader = new Image();
                            loader.crossOrigin = 'anonymous';
                            loader.onload = () => resolve(loader);
                            loader.onerror = () => reject(new Error('Gagal memuat gambar QRIS.'));
                            loader.src = this.imageUrl;
                        });

                        const canvas = document.createElement('canvas');
                        canvas.width = 720;
                        canvas.height = 900;
                        const ctx = canvas.getContext('2d');

                        if (!ctx) {
                            throw new Error('Canvas tidak didukung browser.');
                        }

                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);

                        ctx.fillStyle = '#0f172a';
                        ctx.fillRect(0, 0, canvas.width, 132);

                        ctx.fillStyle = '#ffffff';
                        ctx.textAlign = 'center';
                        ctx.font = '800 32px system-ui, -apple-system, sans-serif';
                        ctx.fillText('QRIS Pembayaran Lungsur.in', canvas.width / 2, 62);

                        ctx.fillStyle = '#cbd5e1';
                        ctx.font = '600 20px system-ui, -apple-system, sans-serif';
                        ctx.fillText('Nominal Transfer: ' + this.formatRupiah(this.amount), canvas.width / 2, 102);

                        const qrSize = 540;
                        const qrX = (canvas.width - qrSize) / 2;
                        const qrY = 176;

                        ctx.strokeStyle = '#e2e8f0';
                        ctx.lineWidth = 4;
                        ctx.strokeRect(qrX - 16, qrY - 16, qrSize + 32, qrSize + 32);

                        ctx.drawImage(img, qrX, qrY, qrSize, qrSize);

                        ctx.fillStyle = '#334155';
                        ctx.font = '700 22px system-ui, -apple-system, sans-serif';
                        ctx.fillText('Lungsur.in Marketplace Mahasiswa Malang', canvas.width / 2, 790);

                        ctx.fillStyle = '#64748b';
                        ctx.font = '500 18px system-ui, -apple-system, sans-serif';
                        ctx.fillText('Scan via QRIS Mobile Banking atau e-Wallet, lalu unggah bukti bayar.', canvas.width / 2, 830);

                        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
                        if (blob) {
                            const blobUrl = URL.createObjectURL(blob);
                            this.triggerAnchorDownload(blobUrl, filename);
                            setTimeout(() => URL.revokeObjectURL(blobUrl), 2500);
                            this.downloadMessage = 'Gambar QRIS berhasil diunduh ke perangkat.';
                        } else {
                            this.triggerAnchorDownload(this.imageUrl, 'QRIS-Lungsurin-' + this.amount + '.jpg');
                            this.downloadMessage = 'Gambar QRIS siap disimpan.';
                        }
                    } catch (err) {
                        try {
                            const res = await fetch(this.imageUrl);
                            const blob = await res.blob();
                            const fallbackUrl = URL.createObjectURL(blob);
                            this.triggerAnchorDownload(fallbackUrl, 'QRIS-Lungsurin-' + this.amount + '.jpg');
                            setTimeout(() => URL.revokeObjectURL(fallbackUrl), 2500);
                            this.downloadMessage = 'Gambar QRIS berhasil diunduh.';
                        } catch (fallbackErr) {
                            this.downloadFailed = true;
                            this.downloadMessage = 'Unduhan otomatis diblokir browser. Gunakan tombol "Buka Gambar" untuk menyimpan QRIS.';
                        }
                    } finally {
                        this.downloading = false;
                    }
                }
            };
        };
    </script>
@endonce

<div id="{{ $qrisUid }}"
     class="bg-gradient-to-b from-slate-50 to-white border {{ $accentBorder }} rounded-3xl p-5 sm:p-6 text-center shadow-xs"
     x-data="qrisBoxComponent({ amount: {{ (int) $amount }}, imageUrl: @js($qrisImageUrl) })">

    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-900 text-white text-[11px] font-bold tracking-wide uppercase mb-4">
        <span>QRIS Resmi Lungsur.in</span>
        <span>&bull;</span>
        <span>Semua e-Wallet &amp; Bank</span>
    </div>

    <div class="bg-white border-2 border-slate-200 rounded-2xl p-3.5 sm:p-4 max-w-[270px] mx-auto shadow-sm">
        <div class="text-[11px] font-black text-slate-900 tracking-tight mb-2">
            Lungsur.in Payment
        </div>

        <div class="aspect-square w-full bg-white rounded-xl overflow-hidden border border-slate-100 flex items-center justify-center p-1">
            <img x-ref="qrisImage"
                 src="{{ $qrisImageUrl }}"
                 alt="Kode QRIS Statis Resmi Lungsur.in untuk pembayaran Rp {{ number_format($amount, 0, ',', '.') }}"
                 class="w-full h-full object-contain">
        </div>

        <div class="mt-2.5 text-[11px] font-semibold text-slate-600">
            NMID: ID1026000018881 &bull; Lungsur.in Malang
        </div>
    </div>

    <div class="mt-4 space-y-1">
        <div class="text-xs font-semibold text-slate-600">Nominal Pembayaran</div>
        <div class="text-2xl font-black text-slate-900 tabular-nums">
            Rp {{ number_format($amount, 0, ',', '.') }}
        </div>
    </div>

    <div class="mt-4 flex flex-col sm:flex-row items-center justify-center gap-2.5">
        <button type="button"
                @click="downloadQrisImage()"
                :disabled="downloading"
                class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-xs transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 {{ $accentBtn }}"
                :class="{ 'opacity-60 cursor-wait': downloading }">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            <span x-text="downloading ? 'Menyiapkan Gambar...' : 'Unduh Gambar QRIS'">Unduh Gambar QRIS</span>
        </button>

        <a href="{{ $qrisImageUrl }}"
           target="_blank"
           rel="noopener noreferrer"
           class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 text-xs font-bold shadow-xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
            </svg>
            <span>Buka Gambar</span>
        </a>
    </div>

    <p x-show="downloadMessage"
       x-cloak
       x-text="downloadMessage"
       :class="downloadFailed ? 'text-rose-700' : 'text-emerald-700'"
       class="mt-2.5 text-xs font-semibold"></p>

    <p class="mt-3 text-xs text-slate-600 leading-relaxed max-w-sm mx-auto">
        Unduh gambar QRIS lalu pindai dari galeri aplikasi GoPay, OVO, DANA, ShopeePay, atau Mobile Banking. Setelah bayar, unggah bukti transfer di bawah ini.
    </p>

    <div class="mt-4 text-left rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 sm:p-4 space-y-2 text-xs text-slate-700">
        <div class="font-bold text-slate-900">Ketentuan Selisih Transfer (Kurang / Lebih Bayar)</div>
        <ul class="list-disc list-inside space-y-1 leading-relaxed text-[11px] sm:text-xs">
            <li><strong>Kurang bayar:</strong> Pembayaran akan ditolak dengan catatan nominal kekurangan. Silakan transfer sisa kekurangannya lalu unggah ulang bukti transfer gabungan/terbaru.</li>
            <li><strong>Lebih bayar:</strong> Layanan tetap akan disetujui oleh admin, dan selisih kelebihan transfer dapat dikembalikan manual melalui WhatsApp Admin dengan melampirkan bukti mutasi.</li>
        </ul>
        <div class="pt-1 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70">
            <span class="text-[11px] text-slate-600">Butuh bantuan atau klaim kelebihan transfer?</span>
            <a href="https://wa.me/6285791402413?text={{ rawurlencode('Halo Admin Lungsur.in, saya ingin konfirmasi/klaim selisih pembayaran QRIS (Rp ' . number_format($amount, 0, ',', '.') . '). Berikut bukti mutasi saya:') }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition">
                <span>WhatsApp Admin (+62 857-9140-2413)</span>
            </a>
        </div>
    </div>
</div>
