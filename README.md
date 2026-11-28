<p align="center">
  <img src="public/favicon.ico" width="72" height="72" alt="Logo KosKu">
</p>

<h1 align="center">Manajemen Rumah Kos — KosKu</h1>

<p align="center">
  <a href="https://github.com/galng/manajemen-rumah-kos/actions/workflows/ci.yml"><img src="https://github.com/galng/manajemen-rumah-kos/actions/workflows/ci.yml/badge.svg" alt="Status CI"></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-%E2%89%A58.2-777BB4?logo=php&logoColor=white" alt="PHP"></a>
  <a href="https://codeigniter.com/"><img src="https://img.shields.io/badge/CodeIgniter-4.7-EF4223?logo=codeigniter&logoColor=white" alt="CodeIgniter"></a>
  <img src="https://img.shields.io/badge/bahasa-Indonesia-0169B4?logo=google-translate&logoColor=white" alt="Bahasa Indonesia">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-green.svg" alt="Lisensi MIT"></a>
  <a href="https://github.com/galng/manajemen-rumah-kos/stargazers"><img src="https://img.shields.io/github/stars/galng/manajemen-rumah-kos?style=flat&logo=github&label=bintang" alt="Bintang GitHub"></a>
</p>

<p align="center">
  <b>Aplikasi manajemen rumah kos multi-properti</b> — kamar, penyewa, kontrak, tagihan, pembayaran,<br>
  pengeluaran, keluhan, inventaris, dan laporan keuangan.<br>
  Seluruh antarmuka berbahasa Indonesia dengan mata uang <b>IDR</b>.
</p>

---

## Kenapa proyek ini?

- **Otorisasi dua lapis** — filter route *dan* scoping query per `property_id`, dirancang untuk menahan IDOR
  (pengelola properti A tidak bisa membaca data properti B walau mengubah ID di URL).
- **Pembuatan tagihan idempoten** — aman dijalankan berkali-kali oleh cron tanpa menghasilkan invoice ganda.
- **Integritas keuangan** — pembayaran, refund deposit, dan check-out dibungkus transaksi database;
  setiap perubahan signifikan tercatat di `activity_logs`.
- **MFA TOTP, CSRF, rate limit, dan audit trail** — temuan lengkap di
  [`docs/SECURITY_AUDIT_AUTH.md`](docs/SECURITY_AUDIT_AUTH.md).
- **Migrations-only schema** — setiap perubahan skema dapat ditelusuri dan diulang di mesin lain.

> ⭐ **Kalau proyek ini bermanfaat, tekan tombol *Star*** — membantu developer Indonesia lain menemukannya.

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
composer test                 # alias untuk: php vendor/bin/phpunit
npm run build                 # pastikan CSS ter-build bila kelas baru ditambahkan
```

> Dua tes database (`ExampleDatabaseTest`) membutuhkan ekstensi PHP **`sqlite3`** —
> di XAMPP: aktifkan `extension=sqlite3` di `php.ini`, lalu restart Apache.

## Dokumen terkait

| Dokumen | Isi |
| --- | --- |
| [`docs/BLUEPRINT_IMPLEMENTASI.md`](docs/BLUEPRINT_IMPLEMENTASI.md) | Daftar tugas, skeleton kode, kriteria terima per modul |
| [`docs/SECURITY_AUDIT_AUTH.md`](docs/SECURITY_AUDIT_AUTH.md) | Hasil audit keamanan & autentikasi |
| [`docs/Perancangan Aplikasi Manajemen Rumah Kos - arsip v1.0.md`](docs/Perancangan%20Aplikasi%20Manajemen%20Rumah%20Kos%20-%20arsip%20v1.0.md) | Dokumen perancangan (single source of truth) |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Aturan kontribusi & alur pull request |
| [`SECURITY.md`](SECURITY.md) | Cara melaporkan kerentanan |
| [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md) | Kode etik komunitas |

## Berkontribusi

Issue *bug*, usulan fitur, dan pull request sangat dibuka. Baca [`CONTRIBUTING.md`](CONTRIBUTING.md)
sebelum mulai supaya konvensi skema, otorisasi, dan bahasa UI tetap konsisten.

## Lisensi

MIT — lihat [`LICENSE`](LICENSE).

Kode pihak ketiga yang ikut serta tetap memakai lisensinya masing-masing,
terutama framework **CodeIgniter 4** (MIT, © British Columbia Institute of Technology
dan CodeIgniter Foundation) serta Dompdf, Tailwind CSS, dan pustaka front-end lain.

---

<p align="center">Dibuat dengan CodeIgniter 4 · Tailwind CSS · Dompdf · Chart.js<br>
<b>⭐ Star repository ini kalau bermanfaat</b> — terima kasih!</p>
