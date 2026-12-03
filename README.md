# Sistem Penawaran CNG & Studi Kelayakan — PT Bumigas Mitra Sejahtera

Prototipe sistem penawaran CNG dan studi kelayakan (Feasibility Study) untuk tim Marketing, Finance / Keuangan, dan Manajemen **PT Bumigas Mitra Sejahtera**. Dibangun menggunakan **Laravel 10** (disesuaikan dengan PHP 8.1.10 terpasang), database **MySQL**, dan desain **Glassy Dashboard** bertema korporat `bumigas.id`.

## Fitur Utama
1. **Perhitungan Terpusat (Single Source of Truth)**: Seluruh rumus energi (LPG / Solar / Batu Bara / m3 langsung), harga jual USD/MMBTU, omzet, margin kotor, biaya operasional, untung bersih, penghematan klien (termasuk peringatan merah bila negatif), kapasitas PRS, break-even, dan tabel sensitivitas dihitung di server melalui `App\Services\QuotationCalculatorService` (presisi `bcmath` + kolom `DECIMAL`).
2. **Alur Persetujuan & Versioning (State Machine)**:
   `draft -> diajukan -> review_finance -> [revisi -> draft (versi baru v2, v3, ...)] atau acc_finance -> menunggu_manajemen -> disetujui | ditolak`
   - Setiap transisi dicatat permanen di `quotation_events` lengkap dengan snapshot omzet, biaya, untung, dan margin %.
   - Harga jual CNG berstatus **HARGA SEMENTARA** dan cetak eksternal ber-watermark **DRAFT — BELUM DISETUJUI** sampai disetujui Manajemen.
   - Versi lama tetap tersimpan hanya-baca.
3. **Pemisahan Ketat Tampilan Internal vs Eksternal**:
   - Tampilan eksternal (`/penawaran/{id}/eksternal`) memakai route, controller (`ExternalQuotationController`), DTO (`ExternalQuotationPresenter`), dan view terpisah di balik login. Field harga beli, biaya internal, margin, untung, dan break-even tidak pernah dikirim ke view eksternal.
4. **Integrasi Google Maps (dengan Cache & Fallback Manual)**:
   - Places Autocomplete di alamat klien, perhitungan jarak jalan dari server (`Routes API` + fallback `Distance Matrix`), cache database (`distance_caches`), tombol **Hitung Ulang**, serta peta interaktif. Apabila API key kosong atau gagal, input manual tetap berjalan penuh.

## Cara Menjalankan

Prasyarat: **PHP 8.1+** (ekstensi `pdo_mysql`, `bcmath`, `mbstring`, `openssl`), **Composer**, dan **MySQL 8+**.

```bash
cd "C:\WORK\PT BUMIGAS MITRA SEJAHTERA\ERP SYSTEM"
composer install
copy .env.example .env
php artisan key:generate
```

1. Buat database MySQL `bumigas_cng` (dan `bumigas_cng_test` untuk menjalankan automated test) lalu sesuaikan `DB_*` di `.env`.
2. Jalankan migrasi dan seeder demo (termasuk Kasus Acuan 1 & 2 serta 1 penawaran di tiap status):
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```
4. Buka `http://127.0.0.1:8000` di browser.

### Akun Demo Review (Kata Sandi: `password`)
| Peran | Nama | Email | Hak Utama |
|---|---|---|---|
| Marketing | Pak Roma | `roma@bumigas.local` | Buat/edit draft miliknya, ajukan ke Finance, buat versi revisi |
| Marketing | Rina Marketing | `rina@bumigas.local` | Akun marketing kedua untuk uji isolasi data RBAC |
| Finance | Mba Naning | `naning@bumigas.local` | Lihat semua penawaran, antrian Review Finance (ACC / Minta Revisi) |
| Manajemen | Mas Gavin | `gavin@bumigas.local` | Lihat semua penawaran, Persetujuan Manajemen (Accept / Decline) |
| Manajemen | Pak Reza | `reza@bumigas.local` | Approver Manajemen kedua |
| Admin | Admin Sistem | `admin@bumigas.local` | Kelola pengaturan, referensi bahan bakar, PRS, template, & pengguna |

## Cara Mengisi Google Maps API Key
Tambahkan dua key terpisah di file `.env` (keduanya opsional — tanpa key, sistem tetap berjalan penuh dengan input jarak manual):

```env
GOOGLE_MAPS_BROWSER_KEY=AIzaSy...   # Batasi via HTTP Referrer di Google Cloud Console (Maps JS API + Places API)
GOOGLE_MAPS_SERVER_KEY=AIzaSy...    # Batasi via IP Server (Routes API / Distance Matrix API)
```

Titik asal (*Mother Station*) dapat diubah kapan saja melalui menu **Pengaturan & Master -> Umum, Maps & Asumsi**. Biaya toll tidak diambil dari Google Maps dan tetap diinput manual pada rincian biaya.

## Menjalankan Pengujian Otomatis
```bash
php artisan test
```
Pengujian mencakup:
- **Unit & Feature Test Angka Acuan**: Kasus 1 (*FS RS. Wongsonegoro Semarang*) dan Kasus 2 (*Garmen Palur*) dengan toleransi <= 1 sen (aktual presisi 0 sen).
- **State Machine Test**: Seluruh transisi sah, penolakan setiap transisi ilegal, wajib catatan saat minta revisi, pembuatan versi revisi (v2) dengan versi lama tetap hanya-baca, serta proteksi immutability `quotation_events`.
- **External Data Leakage Test**: Memastikan HTML tampilan eksternal di balik login tidak memuat kata/angka harga beli, margin, biaya internal, untung, atau break-even, serta menampilkan label `HARGA SEMENTARA` & watermark `DRAFT — BELUM DISETUJUI` sebelum disetujui.
- **RBAC Test**: Isolasi penawaran antar-marketing, pembatasan edit hanya saat draft, hak ubah referensi bahan bakar hanya untuk Admin/Manajemen dengan log audit, serta pengaturan dinamis izin melihat angka internal per peran.

## Daftar 7 Asumsi Terbuka (Semua Dapat Diubah di Menu Pengaturan)
1. **Faktor konversi m3/MMBTU**: Default `27,85` untuk volume & harga, dengan opsi *override per penawaran* aktif secara default (karena Excel memakai `27,75 / 27,84 / 27,85 / 28`).
2. **Basis biaya GTM**: Item seperti *"GTM 10FT 5 unit x Rp 27,5 juta"* dianggap biaya **Sewa / Cicilan per Bulan** (label dapat diubah di Pengaturan).
3. **Pengali Solar & Ritase (`x4` pada Palur)**: Dilabeli **"Jumlah Unit / Rit per Hari"** dan dapat diubah di Pengaturan.
4. **PPN**: Default **mati** — omzet, margin, dan penghematan dihitung **tanpa PPN** (tersedia toggle di Pengaturan).
5. **Perlakuan Fee per m3**: Dianggap **biaya operasional perusahaan**, bukan pengurang harga jual.
6. **Volume Minimum (Take-or-Pay)**: Tersedia toggle di Pengaturan dengan nilai default **mati** (belum ada di Excel saat ini).
7. **Hak Melihat Angka Internal**: Diatur lewat checkbox per peran di menu Pengaturan (default: Marketing, Finance, Manajemen, dan Admin diizinkan; dapat dicabut per peran kapan saja).
