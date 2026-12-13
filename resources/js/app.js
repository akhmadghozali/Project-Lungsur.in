import Alpine from 'alpinejs';

/**
 * Kompresi dan ubah ukuran gambar di sisi klien agar unggahan lebih cepat
 * dan tidak melebihi batas ukuran request server (HTTP 413).
 */
window.compressImageFile = async function compressImageFile(file, options = {}) {
    const maxWidth = options.maxWidth || 1280;
    const maxHeight = options.maxHeight || 1280;
    const maxBytes = options.maxBytes || 180 * 1024;
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];

    if (!file || !allowedTypes.includes(file.type)) {
        return file;
    }

    if (file.type === 'image/webp' && file.size <= maxBytes) {
        return file;
    }

    try {
        const bitmapUrl = URL.createObjectURL(file);
        const img = await new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = reject;
            image.src = bitmapUrl;
        });
        URL.revokeObjectURL(bitmapUrl);

        let width = img.naturalWidth || img.width;
        let height = img.naturalHeight || img.height;

        const ratio = Math.min(maxWidth / width, maxHeight / height, 1);
        width = Math.max(1, Math.round(width * ratio));
        height = Math.max(1, Math.round(height * ratio));

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        if (!ctx) return file;

        const renderBlob = (w, h, q) => new Promise((resolve) => {
            canvas.width = w;
            canvas.height = h;
            ctx.clearRect(0, 0, w, h);
            ctx.drawImage(img, 0, 0, w, h);
            canvas.toBlob((blob) => {
                if (blob && blob.type === 'image/webp') {
                    resolve(blob);
                } else {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob((jpgBlob) => resolve(jpgBlob), 'image/jpeg', q);
                }
            }, 'image/webp', q);
        });

        let quality = 0.84;
        let blob = await renderBlob(width, height, quality);

        while (blob && blob.size > maxBytes && quality > 0.45) {
            quality = Math.max(0.45, quality - 0.1);
            blob = await renderBlob(width, height, quality);
        }

        while (blob && blob.size > maxBytes && Math.max(width, height) > 720) {
            width = Math.round(width * 0.8);
            height = Math.round(height * 0.8);
            blob = await renderBlob(width, height, 0.72);
        }

        if (!blob) {
            return file;
        }

        const isWebp = blob.type === 'image/webp';
        const baseName = file.name.replace(/\.[^/.]+$/, '');
        return new File([blob], `${baseName}.${isWebp ? 'webp' : 'jpg'}`, {
            type: isWebp ? 'image/webp' : 'image/jpeg',
            lastModified: Date.now(),
        });
    } catch (_) {
        return file;
    }
};

window.parseRupiahDigits = function parseRupiahDigits(val) {
    return String(val ?? '').replace(/[^\d]/g, '');
};

window.formatRupiahInput = function formatRupiahInput(val) {
    const digits = window.parseRupiahDigits(val);
    if (!digits) return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};

window.Alpine = Alpine;
Alpine.start();
