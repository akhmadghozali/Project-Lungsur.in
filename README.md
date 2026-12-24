# Lungsur.in — Platform Katalog & Lelang Barang Bekas Mahasiswa Malang

Repository resmi pengembangan proyek **Project-Based Learning (PBL) Kelompok 5**, Program Studi D-IV Sistem Informasi Bisnis, Jurusan Teknologi Informasi, Politeknik Negeri Malang.

- **Aplikasi Produksi:** https://lungsurin.my.id/
- **Repository GitHub:** https://github.com/akhmadghozali/Project-Lungsur.in
- **Rilis Tag Milestone 3:** https://github.com/akhmadghozali/Project-Lungsur.in/releases/tag/milestone-3

---

## Tim Pengembang (Kelompok 5)

| Nama | NIM | Peran Utama |
| :--- | :--- | :--- |
| **Akhmad Ghozali** | 244107060112 | Project Manager / Lead Full-Stack Developer |
| **Feby Rahmawati Ahmad** | 244107060139 | System Analyst / UI/UX Designer |
| **Khoirun Nisa Fitriani** | 244107060030 | Frontend Developer |
| **Muhammad Aklilul Hikam** | 244107060059 | Full-Stack Developer / Tester |
| **Nabila Nur 'Abidah Putri Valiandra** | 244107060086 | Quality Assurance / Tester |

---

## Fitur Utama

- **Dual-Flow Autentikasi & Verifikasi KTM:** Pendaftar dengan email kampus resmi (`.ac.id`) aktif otomatis dengan OTP, sedangkan pengguna email umum (Gmail/Yahoo/Outlook) wajib mengunggah foto KTM untuk diverifikasi admin. Mendukung login Google OAuth (`Laravel Socialite`).
- **Katalog & Pencarian Barang:** Filter kategori, kampus, kondisi, rentang harga, pengurutan, tampilan grid 2 kolom pada mobile, serta pratinjau iklan sebelum terbit.
- **Lelang Terbuka:** Sistem bidding dengan hitung mundur waktu lelang, kelipatan bid, batas atas (*bid cap*), serta arsip hasil lelang.
- **Wanted Ads (Papan Kebutuhan Mahasiswa):** Pembeli mengumumkan barang kos yang dicari; penjual dapat menawarkan barang dagangan aktif langsung ke ruang chat dengan proteksi anti-spam (`RateLimiter` & deduplikasi).
- **Chat Real-Time & Notifikasi:** Obrolan privat antar mahasiswa berbasis **Pusher Channels & Laravel Echo** (mendukung lampiran gambar & auto-close saat barang terjual) serta notifikasi aplikasi lintas mode pembeli/penjual.
- **Monetisasi Mikro QRIS (Rp5.000):** Fitur opsional **Boost Iklan (30 hari)** dan **Biaya Pembukaan Lelang** dengan aturan *mutually exclusive* (satu iklan tidak dapat di-boost dan dilelang bersamaan).
- **Panel Admin & Analitik:**
  - Dashboard KPI, filter periode (`7d`, `30d`, `month`, `all`), **3 grafik Chart.js** (Kategori Terpopuler, *Smart Price* harga pasar barang bekas, Tren Pendapatan Mikro 6 bulan), dan cetak laporan PDF (`@media print`).
  - Antrean verifikasi KTM dengan penyimpanan **private storage** (`local` disk) dan notifikasi email otomatis.
  - Verifikasi pembayaran Boost & Pembukaan Lelang secara atomik (`DB::transaction`).
  - Moderasi laporan pelanggaran iklan & akun, termasuk **auto-ban permanen setelah 3 kali takedown iklan**.
- **Halaman Legal & QA Report:** Syarat & Ketentuan, Kebijakan Privasi, serta halaman dashboard laporan QA berbasis HTML.

---

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.17`, Laravel Socialite `^5.31`, Pusher PHP Server `^7.3`
- **Frontend:** Laravel Blade, Tailwind CSS `^4.3.3`, Vite `^8.0.0`, Alpine.js `^3.17.4`, Chart.js, Laravel Echo `^2.6.1`, Pusher JS `^8.6.0`
- **Database:** PostgreSQL (pengembangan lokal & produksi), SQLite `:memory:` (automated testing)
- **Testing & Code Style:** PHPUnit `^12.5`, Laravel Pint `^1.27`

---

## Prasyarat Sistem

- **PHP** `>= 8.3` (ekstensi `pdo_pgsql`, `gd`/WebP, `mbstring`, `openssl`)
- **Composer**
- **Node.js** `>= 18` & NPM
- **PostgreSQL** `>= 14`
- **Git**

---

## Panduan Instalasi Lokal

### 1. Clone Repository
```bash
git clone https://github.com/akhmadghozali/Project-Lungsur.in.git
cd Project-Lungsur.in
git checkout dev
```

### 2. Install Dependensi PHP & Node.js
```bash
composer install
npm install
```

### 3. Konfigurasi File `.env`
```bash
# Windows PowerShell
copy .env.example .env

# Linux / macOS / Git Bash
cp .env.example .env
```

Sesuaikan koneksi PostgreSQL lokal di `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=lungsurin_db
DB_USERNAME=postgres
DB_PASSWORD=password_postgres_kamu
```

> Pastikan database `lungsurin_db` sudah dibuat terlebih dahulu di PostgreSQL (`CREATE DATABASE lungsurin_db;`).

### 4. Generate App Key & Storage Link
```bash
php artisan key:generate
php artisan storage:link
```

### 5. Migrasi & Seeding Database
```bash
php artisan migrate --seed
```

### 6. Build / Jalankan Server Pengembangan
Untuk development, buka dua terminal:
```bash
# Terminal 1 — Vite dev server
npm run dev

# Terminal 2 — Laravel dev server
php artisan serve
```

Untuk build aset produksi:
```bash
npm run build
```

Akses aplikasi di `http://127.0.0.1:8000`.

---

## Akun Demo / Testing (Hasil Seeder)

| Peran | Email | Password | Status |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@lungsurin.test` | `password` | Active |
| **Mahasiswa Demo 1–5** | `demo1@lungsurin.test` s.d. `demo5@lungsurin.test` | `password` | Active (buyer) |
| **Mahasiswa Email Kampus** | `dina@student.polinema.ac.id` | `password` | Active (buyer) |
| **Antrean Pending KTM** | `budi.santoso@gmail.com`, `siti.aminah@yahoo.com`, `rizky.pratama@outlook.com` | `password` | Pending verifikasi KTM |

*(Opsional: jika menjalankan `AccountReportTestingSeeder` secara terpisah, tersedia `tester.buyer@polinema.ac.id`, `tester.seller1@polinema.ac.id`, dan `tester.seller2@polinema.ac.id` dengan password `Testing123!`.)*

---

## Pengujian Otomatis (Automated Testing)

Pengujian otomatis menggunakan PHPUnit dengan database SQLite in-memory:
```bash
php artisan test
```

---

## Struktur Database (22 Tabel Migrasi)

### Tabel Inti Aplikasi (15 Tabel)
1. `users` — Data pengguna (mahasiswa & admin), status verifikasi KTM, dan status ban
2. `campus_domains` — Daftar putih domain email resmi perguruan tinggi (`.ac.id`)
3. `categories` — Kategori barang bekas kos
4. `listings` — Data iklan barang dagangan
5. `listings_images` — Galeri foto barang pada iklan
6. `auctions` — Konfigurasi & status sesi lelang terbuka
7. `auctions_bids` — Riwayat penawaran (*bid*) pada lelang
8. `wanted_ads` — Papan pengumuman barang yang sedang dicari mahasiswa
9. `conversations` — Ruang obrolan privat antara pembeli dan penjual
10. `messages` — Pesan obrolan real-time (teks & gambar)
11. `boost_payments` — Transaksi pembayaran QRIS Boost iklan (Rp5.000)
12. `auction_payments` — Transaksi pembayaran QRIS pembukaan lelang (Rp5.000)
13. `reports` — Laporan pelanggaran iklan & akun
14. `listing_takedowns` — Riwayat takedown iklan (acuan auto-ban permanen 3× takedown)
15. `notifications` — Notifikasi aplikasi (*in-app*)

### Tabel Infrastruktur Laravel (7 Tabel)
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs` (ditambah tabel pelacak `migrations`).

---

## Alur Kolaborasi Git

1. Hindari `git push` langsung ke branch `main`.
2. Selalu sinkronkan branch `dev` sebelum bekerja (`git pull origin dev`).
3. Buat branch baru untuk setiap fitur atau perbaikan (`git checkout -b feat/nama-fitur` atau `fix/nama-bug`).
4. Commit dengan pesan yang jelas, push ke branch fitur, lalu ajukan Pull Request ke branch `dev`.
