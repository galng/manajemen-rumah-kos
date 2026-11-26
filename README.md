# Manajemen Rumah Kos (KosKu)

Aplikasi manajemen rumah kos berbasis **CodeIgniter 4** untuk multi-properti: kamar, penyewa, kontrak, tagihan, pembayaran, pengeluaran, keluhan, inventaris, dan laporan keuangan — seluruh antarmuka berbahasa Indonesia dengan mata uang **IDR**.

> Dokumen perancangan (single source of truth): [`docs/Perancangan Aplikasi Manajemen Rumah Kos - arsip v1.0.md`](docs/Perancangan%20Aplikasi%20Manajemen%20Rumah%20Kos%20-%20arsip%20v1.0.md)
> Blueprint implementasi & kriteria terima: [`docs/BLUEPRINT_IMPLEMENTASI.md`](docs/BLUEPRINT_IMPLEMENTASI.md)

## Fitur

| Modul | Keterangan |
| --- | --- |
| **Auth & keamanan** | Login, MFA TOTP (wajib per role), forgot/reset password, CAPTCHA, rate limit, log aktivitas |
| **Multi-properti** | Role `admin` (semua properti), `pengelola` (scope properti), `penghuni` (data sendiri) |
| **Kamar & tipe** | Tipe kamar, fasilitas, status `tersedia/terisi/perawatan/nonaktif`, pembacaan meteran |
| **Penyewa & kontrak** | Kontrak, perpanjangan, deposit, check-out, pengingat masa berlaku |
| **Tagihan & pembayaran** | Billing otomatis idempoten, invoice `draft/terbit/sebagian/lunas/jatuh_tempo/batal`, pembayaran, kwitansi PDF |
| **Keuangan** | Pengeluaran & kategori, laporan laba/rugi, ekspor CSV |
| **Operasional** | Keluhan + update, perawatan, inventaris & perpindahan stok, notifikasi |
| **Pelaporan** | Dasbor Chart.js, laporan per periode, ekspor CSV (pemisah `;` + UTF-8 BOM) |

## Kebutuhan

- PHP **≥ 8.2** (ekstensi `intl`, `mbstring`, `mysqli`)
- MySQL / MariaDB
- Composer, Node.js (untuk build CSS Tailwind)
- Web server yang menunjuk ke folder **`public/`** (bukan root project)

## Instalasi

```bash
# 1. Dependensi PHP
composer install

# 2. Konfigurasi environment
cp .env.example .env         # Windows (PowerShell): Copy-Item .env.example .env
# lalu isi app.baseURL dan kredensial database

# 3. Database
mysql -u root -e "CREATE DATABASE kos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php spark migrate
php spark db:seed DatabaseSeeder

# 4. Aset front-end
npm install
npm run build                # npm run watch saat development
```

Buka `http://localhost/kos/public/` (atau vhost kamu). Akun awal dibuat oleh `AdminUserSeeder` — lihat `app/Database/Seeds/AdminUserSeeder.php` dan **segera ganti password** setelah login pertama.

## Perintah terjadwal (cron harian)

Semua perintah ada di grup spark `KosKu` (`php spark list KosKu`):

| Perintah | Fungsi |
| --- | --- |
| `php spark billing:generate` | Membuat tagihan periode berjalan (idempoten — aman diulang) |
| `php spark invoice:remind` | Pengingat jatuh tempo invoice |
| `php spark contract:expire` | Peringatan kontrak mau habis |
| `php spark maintenance:remind` | Pengingat jadwal perawatan |
| `php spark backup:db` | Backup database SQL + uploads ke `writable/backups/` |

Contoh entri cron (07.00 WIB setiap hari):

```cron
0 7 * * * cd /path/to/kos && php spark billing:generate && php spark invoice:remind
```

## Struktur

```
app/
  Commands/      # perintah spark terjadwal
  Config/        # Routes, Filters, Database, ...
  Controllers/   # Admin/, Manager/, Tenant/, Api/, Auth
  Database/      # Migrations (satu-satunya cara ubah skema) & Seeds
  Entities/Models/
  Filters/       # auth, role, property.scope, mfa, captcha
  Libraries/     # CsvExporter, PdfExporter, FileUploader, SecurityService
  Services/      # BillingService, ContractService, PaymentService, ReportService
  Views/         # admin/, manager/, tenant/, auth/, layouts/
public/          # document root — index.php, assets/
writable/        # cache, logs, session, uploads, backups (tidak ikut repo)
docs/            # dokumen perancangan & audit
```

## Konvensi yang tidak boleh dilanggar

- **Otorisasi dua lapis**: filter route (`auth`, `role:…`, `property.scope`) **DAN** scoping query per `property_id` di model — cegah IDOR.
- Skema database **hanya lewat migration**; tabel jamak huruf kecil, kolom `snake_case`, uang `DECIMAL(14,2)`.
- Nilai enum dan seluruh teks UI berbahasa Indonesia, zona waktu `Asia/Jakarta`.
- Respons AJAX memakai satu amplop: `{ status, message, data, errors }`.
- Pembuatan tagihan **idempoten** (unique key kontrak + periode) — aman dijalankan berulang.
- Ekspor CSV: pemisah `;` + UTF-8 BOM.
- Upload ke `writable/uploads`, disajikan lewat controller yang mengecek izin — bukan URL publik langsung.

## Pengujian

```bash
php composer test        # atau: php vendor/bin/phpunit
```

## Lisensi

MIT — lihat [`LICENSE`](LICENSE).
