# Perancangan Aplikasi Manajemen Rumah Kos

*Aplikasi web berbasis CodeIgniter 4, MySQL, Tailwind CSS, dan jQuery · Dokumen Perancangan Sistem v1.0*

## 1. Ringkasan Proyek

### 1.1 Latar Belakang

Pengelolaan rumah kos secara manual (buku catatan, spreadsheet, atau pesan singkat) rawan kesalahan: tagihan terlewat, pembayaran sulit dilacak, keluhan penghuni tidak tertangani, dan laporan keuangan tidak akurat. Pemilik yang memiliki lebih dari satu properti menghadapi kesulitan yang lebih besar karena data tersebar. Aplikasi ini dirancang untuk memusatkan seluruh operasional kos dalam satu sistem web yang modern, responsif, dan mudah digunakan di ponsel maupun komputer.

### 1.2 Tujuan

1. Menyediakan dashboard operasional yang menampilkan kondisi kos secara real time (okupansi, tagihan jatuh tempo, pendapatan, keluhan).
2. Mengelola banyak properti dan banyak pengelola dalam satu aplikasi dengan pembatasan data per properti.
3. Mengotomatiskan siklus sewa: kontrak, tagihan bulanan, pembayaran, deposit, dan pengingat.
4. Mencatat pengeluaran, perawatan, dan inventaris agar biaya operasional terkendali.
5. Menghasilkan laporan keuangan yang dapat diekspor ke PDF dan CSV.
6. Menyediakan portal mandiri bagi penghuni untuk melihat tagihan, membayar, dan mengajukan keluhan.

### 1.3 Ruang Lingkup

**Termasuk dalam sistem:**

- Dashboard dan statistik operasional.
- Manajemen multi-properti dan pengelola.
- Manajemen kamar, tipe kamar, dan fasilitas.
- Manajemen data penghuni.
- Kontrak sewa bulanan dan tahunan.
- Tagihan otomatis (terjadwal) dan manual.
- Pencatatan pembayaran dan deposit.
- Pengeluaran operasional.
- Keluhan dan perawatan fasilitas.
- Manajemen inventaris.
- Laporan keuangan dengan ekspor PDF/CSV.
- Portal mandiri penghuni.
- Hak akses berbasis peran (Admin, Pengelola, Penghuni).

**Di luar cakupan versi 1.0 (opsional pengembangan lanjut):** integrasi payment gateway otomatis, aplikasi mobile native, integrasi smart lock/IoT, dan pembukuan akuntansi penuh (jurnal umum).

### 1.4 Asumsi dan Batasan

- Pembayaran penghuni pada versi 1.0 dicatat secara manual (tunai/transfer) dengan unggah bukti transfer yang diverifikasi pengelola.
- Mata uang tunggal: Rupiah (IDR). Zona waktu: Asia/Jakarta.
- Satu kamar hanya memiliki satu kontrak aktif pada satu waktu (kamar bersama dapat dimodelkan sebagai kapasitas kamar).
- Server berjalan pada PHP 8.1+ dan MySQL 8 / MariaDB 10.6+.

## 2. Aktor dan Hak Akses

### 2.1 Definisi Peran

| Peran | Deskripsi | Cakupan Data |
| --- | --- | --- |
| **Admin** | Pemilik atau administrator sistem. Mengatur seluruh properti, pengelola, dan konfigurasi. | Semua properti |
| **Pengelola** | Penanggung jawab operasional satu atau beberapa properti. | Hanya properti yang ditugaskan |
| **Penghuni** | Penyewa kamar yang memiliki kontrak. | Hanya data miliknya sendiri |

### 2.2 Matriks Hak Akses

Keterangan: ✔ = akses penuh, ◐ = akses terbatas (sesuai penjelasan), – = tidak ada akses.

| Fitur | Admin | Pengelola | Penghuni |
| --- | --- | --- | --- |
| Dashboard global semua properti | ✔ | – | – |
| Dashboard per properti | ✔ | ✔ (properti sendiri) | – |
| Kelola properti | ✔ | ◐ (ubah data properti sendiri) | – |
| Kelola akun pengelola | ✔ | – | – |
| Kelola tipe kamar dan fasilitas | ✔ | ✔ | – |
| Kelola kamar | ✔ | ✔ | – |
| Kelola data penghuni | ✔ | ✔ | ◐ (profil sendiri) |
| Kelola kontrak | ✔ | ✔ | ◐ (lihat kontrak sendiri) |
| Buat dan ubah tagihan | ✔ | ✔ | – |
| Lihat tagihan | ✔ | ✔ | ◐ (milik sendiri) |
| Catat dan verifikasi pembayaran | ✔ | ✔ | ◐ (unggah bukti bayar) |
| Kelola deposit | ✔ | ✔ | ◐ (lihat status) |
| Pengeluaran operasional | ✔ | ✔ | – |
| Keluhan dan perawatan | ✔ | ✔ | ◐ (buat dan pantau keluhan sendiri) |
| Inventaris | ✔ | ✔ | – |
| Laporan dan ekspor | ✔ | ◐ (properti sendiri) | – |
| Pengaturan sistem dan log aktivitas | ✔ | – | – |

### 2.3 Prinsip Otorisasi

- Otorisasi dilakukan di **dua lapis**: filter route (cek peran) dan lapisan query (cek kepemilikan properti/penghuni).
- Setiap tabel data operasional memiliki kolom `property_id` agar query pengelola otomatis dibatasi ke properti yang ditugaskan.
- Penghuni hanya dapat mengakses record dengan `tenant_id` yang cocok dengan akun yang sedang login.

## 3. Arsitektur Sistem

### 3.1 Gambaran Arsitektur

Aplikasi menggunakan pola **MVC** bawaan CodeIgniter 4 dengan tambahan lapisan **Service** untuk logika bisnis agar controller tetap ramping.

```
Browser (Tailwind CSS + jQuery + AJAX)
        │  HTTPS
        ▼
CodeIgniter 4
 ├── Filters      : Auth, Role, Property scope, CSRF, Throttle
 ├── Controllers  : Admin/*, Manager/*, Tenant/*, Auth, Api
 ├── Services     : Billing, Payment, Contract, Report, Notification
 ├── Models       : Entity + Query Builder (per tabel)
 ├── Libraries    : PDF (Dompdf), CSV Export, Uploader
 ├── Commands     : spark billing:generate, spark invoice:remind, spark contract:expire
 └── Views        : Layout + komponen Tailwind
        │
        ▼
MySQL (InnoDB, utf8mb4)   ·   Storage: writable/uploads (bukti bayar, foto)
```

### 3.2 Teknologi

| Lapisan | Teknologi | Fungsi |
| --- | --- | --- |
| Backend | CodeIgniter 4 (PHP 8.1+) | Routing, MVC, validasi, keamanan |
| Database | MySQL 8 / MariaDB | Penyimpanan data relasional |
| Frontend | Tailwind CSS 3 | Tampilan modern dan responsif |
| Interaktivitas | jQuery 3 + AJAX | Form dinamis, tabel, modal, filter |
| Tabel data | DataTables (server-side) | Pencarian, urutan, paginasi |
| Grafik | Chart.js | Grafik dashboard dan laporan |
| PDF | Dompdf | Ekspor laporan, kuitansi, invoice |
| Notifikasi dialog | SweetAlert2 | Konfirmasi dan pesan sukses/gagal |
| Penjadwalan | Spark Command + cron | Tagihan otomatis dan pengingat |
| Email (opsional) | CI4 Email / SMTP | Pengiriman invoice dan pengingat |

### 3.3 Struktur Folder

```
app/
├── Commands/          # BillingGenerate, InvoiceRemind, ContractExpire
├── Config/            # Routes.php, Filters.php, App.php
├── Controllers/
│   ├── Auth.php
│   ├── Admin/         # Dashboard, Property, Manager, Setting, ActivityLog
│   ├── Manager/       # Dashboard, RoomType, Room, Tenant, Contract,
│   │                  # Invoice, Payment, Deposit, Expense,
│   │                  # Complaint, Inventory, Report
│   └── Tenant/        # Dashboard, Invoice, Payment, Complaint, Profile
├── Entities/          # Entity per tabel
├── Filters/           # AuthFilter, RoleFilter, PropertyScopeFilter
├── Libraries/         # PdfExporter, CsvExporter, FileUploader
├── Models/            # UserModel, PropertyModel, RoomModel, ...
├── Services/          # BillingService, PaymentService, ContractService,
│                      # ReportService, NotificationService
├── Database/
│   ├── Migrations/    # Skema tabel berurutan
│   └── Seeds/         # Data awal (admin, kategori, fasilitas)
└── Views/
    ├── layouts/       # admin.php, tenant.php, auth.php
    ├── components/    # sidebar, navbar, card, modal, table, badge
    ├── admin/ manager/ tenant/ pdf/
public/
├── assets/ (css, js, img)
writable/uploads/      # Bukti bayar, foto kamar, foto keluhan
```

### 3.4 Konvensi Pengembangan

- Nama tabel jamak huruf kecil (`rooms`, `invoices`); kolom `snake_case`.
- Seluruh tabel memiliki `created_at`, `updated_at`, dan `deleted_at` (soft delete) bila relevan.
- Nominal uang disimpan sebagai `DECIMAL(14,2)`.
- Validasi input memakai aturan CI4 Validation di sisi server; jQuery hanya melengkapi validasi sisi klien.
- Respons AJAX berformat JSON seragam: `{ status, message, data, errors }`.
- Perubahan skema hanya melalui migration agar dapat dilacak versi.

## 4. Desain Basis Data

### 4.1 Ikhtisar Tabel

| Kelompok | Tabel |
| --- | --- |
| Akses dan pengguna | `users`, `property_managers` |
| Properti dan kamar | `properties`, `room_types`, `facilities`, `room_type_facilities`, `rooms` |
| Penghuni dan kontrak | `tenants`, `contracts`, `contract_services`, `meter_readings` |
| Keuangan | `invoices`, `invoice_items`, `payments`, `deposits`, `expense_categories`, `expenses` |
| Pemeliharaan | `complaints`, `complaint_updates`, `maintenance_records` |
| Inventaris | `inventory_items`, `inventory_movements` |
| Sistem | `notifications`, `activity_logs`, `settings` |

### 4.2 Relasi Utama

```
users 1───────N property_managers N───────1 properties
properties 1──N room_types 1──N rooms
room_types N──N facilities            (via room_type_facilities)
users 1───0..1 tenants               (akun portal penghuni)
tenants 1──N contracts N──1 rooms
contracts 1──N invoices 1──N invoice_items
invoices 1──N payments
contracts 1──0..1 deposits
contracts 1──N contract_services
rooms 1──N meter_readings
properties 1──N expenses N──1 expense_categories
tenants 1──N complaints 1──N complaint_updates
complaints 1──0..N maintenance_records
properties 1──N inventory_items 1──N inventory_movements
```

### 4.3 Kamus Data per Tabel

Semua tabel memiliki `id` (BIGINT UNSIGNED, PK, auto increment), `created_at`, dan `updated_at`. Kolom tersebut tidak diulang di setiap tabel di bawah.

**`users`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| name | VARCHAR(120) | Nama lengkap |
| email | VARCHAR(150) | Unik, dipakai untuk login |
| phone | VARCHAR(20) | Nomor WhatsApp |
| password\_hash | VARCHAR(255) | Hash `password_hash()` |
| role | ENUM('admin','pengelola','penghuni') | Peran akun |
| avatar | VARCHAR(255) NULL | Foto profil |
| is\_active | TINYINT(1) | Status akun |
| last\_login\_at | DATETIME NULL | Login terakhir |

**`properties`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| code | VARCHAR(20) | Kode unik properti, mis. KOS-A |
| name | VARCHAR(150) | Nama kos |
| address, city, province | VARCHAR | Alamat lengkap |
| phone | VARCHAR(20) | Kontak properti |
| total\_floors | TINYINT | Jumlah lantai |
| invoice\_due\_day | TINYINT | Tanggal jatuh tempo default (mis. 5) |
| late\_fee\_type | ENUM('none','flat','percent') | Jenis denda |
| late\_fee\_value | DECIMAL(14,2) | Nilai denda |
| bank\_info | TEXT | Rekening untuk pembayaran |
| rules | TEXT | Tata tertib |
| is\_active | TINYINT(1) | Status |

**`property_managers`** (pivot)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| property\_id | FK properties |  |
| user\_id | FK users | Akun pengelola |
| UNIQUE | (property\_id, user\_id) | Mencegah duplikasi |

**`room_types`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| property\_id | FK |  |
| name | VARCHAR(100) | Mis. Standard, Deluxe, VIP |
| price\_monthly | DECIMAL(14,2) | Harga sewa per bulan |
| price\_yearly | DECIMAL(14,2) NULL | Harga sewa per tahun (bila ada diskon) |
| size\_m2 | DECIMAL(5,1) | Luas kamar |
| capacity | TINYINT | Kapasitas penghuni |
| deposit\_default | DECIMAL(14,2) | Deposit standar |
| description | TEXT |  |

**`facilities`** dan **`room_type_facilities`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| facilities.name | VARCHAR(100) | AC, Kamar mandi dalam, WiFi, Kasur, dll. |
| facilities.category | ENUM('kamar','umum') | Fasilitas kamar atau area bersama |
| facilities.icon | VARCHAR(50) | Nama ikon |
| room\_type\_facilities | (room\_type\_id, facility\_id) | Tabel pivot |

**`rooms`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| property\_id, room\_type\_id | FK |  |
| room\_number | VARCHAR(20) | Unik per properti |
| floor | TINYINT | Lantai |
| price\_override | DECIMAL(14,2) NULL | Harga khusus bila berbeda dari tipe |
| status | ENUM('tersedia','terisi','perawatan','nonaktif') | Status kamar |
| photo | VARCHAR(255) NULL | Foto kamar |
| notes | TEXT NULL |  |

**`tenants`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| user\_id | FK users NULL | Terisi bila punya akun portal |
| property\_id | FK | Properti tempat tinggal |
| full\_name | VARCHAR(150) |  |
| nik | VARCHAR(20) | Nomor KTP |
| gender, birth\_date |  |  |
| phone, email |  | Kontak |
| occupation, institution | VARCHAR | Pekerjaan atau kampus |
| origin\_address | TEXT | Alamat asal |
| emergency\_name, emergency\_phone, emergency\_relation | VARCHAR | Kontak darurat |
| id\_card\_photo | VARCHAR(255) | Foto KTP |
| status | ENUM('calon','aktif','nonaktif') |  |

**`contracts`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| contract\_number | VARCHAR(40) | Unik, mis. KTR/2026/11/0001 |
| property\_id, room\_id, tenant\_id | FK |  |
| type | ENUM('bulanan','tahunan') | Jenis kontrak |
| start\_date, end\_date | DATE | Masa sewa |
| rent\_amount | DECIMAL(14,2) | Sewa per periode tagihan |
| billing\_cycle | ENUM('bulanan','tahunan') | Siklus penagihan |
| billing\_day | TINYINT | Tanggal terbit tagihan |
| deposit\_amount | DECIMAL(14,2) | Nilai deposit |
| auto\_renew | TINYINT(1) | Perpanjang otomatis |
| status | ENUM('draft','aktif','berakhir','dibatalkan') |  |
| terminated\_at, termination\_reason |  | Pemutusan lebih awal |
| document\_file | VARCHAR(255) NULL | Berkas kontrak (PDF) |

**`contract_services`** dan **`meter_readings`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| contract\_services.contract\_id, name, amount, is\_recurring |  | Biaya tambahan tetap (WiFi, laundry, parkir) |
| meter\_readings.room\_id, type | ENUM('listrik','air') | Jenis meteran |
| meter\_readings.period\_month, period\_year |  | Periode |
| meter\_readings.previous\_value, current\_value, rate, amount | DECIMAL | Perhitungan pemakaian |
| meter\_readings.invoice\_id | FK NULL | Terisi setelah ditagihkan |

**`invoices`** dan **`invoice_items`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| invoice\_number | VARCHAR(40) | Unik, mis. INV/2026/11/0001 |
| property\_id, contract\_id, tenant\_id | FK |  |
| period\_month, period\_year | TINYINT, SMALLINT | Periode tagihan |
| issue\_date, due\_date | DATE |  |
| subtotal, discount, late\_fee, total, paid\_amount | DECIMAL(14,2) | Rincian nominal |
| status | ENUM('draft','terbit','sebagian','lunas','jatuh\_tempo','batal') |  |
| source | ENUM('otomatis','manual') | Asal tagihan |
| UNIQUE | (contract\_id, period\_month, period\_year, source='otomatis') | Mencegah tagihan otomatis ganda |
| invoice\_items.invoice\_id, item\_type, description, qty, unit\_price, amount |  | Item: sewa, listrik, air, denda, lainnya |

**`payments`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| payment\_number | VARCHAR(40) | Nomor kuitansi |
| invoice\_id, tenant\_id | FK |  |
| amount | DECIMAL(14,2) | Nominal dibayar |
| method | ENUM('tunai','transfer','ewallet','lainnya') |  |
| paid\_at | DATETIME | Waktu pembayaran |
| proof\_file | VARCHAR(255) NULL | Bukti transfer |
| status | ENUM('menunggu','terverifikasi','ditolak') | Verifikasi pengelola |
| verified\_by, verified\_at | FK users, DATETIME |  |
| notes | TEXT |  |

**`deposits`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| contract\_id | FK (unik) | Satu deposit per kontrak |
| amount | DECIMAL(14,2) | Nilai deposit |
| status | ENUM('belum\_dibayar','ditahan','dikembalikan\_sebagian','dikembalikan','disita') |  |
| received\_at | DATE NULL | Tanggal diterima |
| deduction\_amount, deduction\_reason |  | Potongan kerusakan atau tunggakan |
| refund\_amount, refunded\_at |  | Pengembalian |

**`expense_categories`** dan **`expenses`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| expense\_categories.name | VARCHAR(100) | Listrik, air, gaji, kebersihan, perbaikan, pajak, dll. |
| expenses.property\_id, category\_id | FK |  |
| expenses.expense\_date | DATE |  |
| expenses.description, vendor | VARCHAR |  |
| expenses.amount | DECIMAL(14,2) |  |
| expenses.receipt\_file | VARCHAR(255) NULL | Foto nota |
| expenses.recorded\_by | FK users | Pencatat |

**`complaints`, `complaint_updates`, `maintenance_records`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| complaints.ticket\_number | VARCHAR(30) | Unik, mis. TKT-000123 |
| complaints.property\_id, room\_id, tenant\_id | FK |  |
| complaints.category | ENUM('fasilitas','kebersihan','keamanan','kebisingan','lainnya') |  |
| complaints.title, description, photo |  |  |
| complaints.priority | ENUM('rendah','sedang','tinggi','darurat') |  |
| complaints.status | ENUM('baru','diproses','selesai','ditolak','ditutup') |  |
| complaints.assigned\_to | FK users NULL | Pengelola penanggung jawab |
| complaints.rating | TINYINT NULL | Penilaian penghuni setelah selesai |
| complaint\_updates.complaint\_id, user\_id, message, status\_after |  | Riwayat penanganan |
| maintenance\_records.property\_id, room\_id, complaint\_id | FK | Perawatan terkait atau mandiri |
| maintenance\_records.type | ENUM('korektif','preventif') | Perbaikan atau perawatan berkala |
| maintenance\_records.scheduled\_date, completed\_date | DATE |  |
| maintenance\_records.technician, cost, expense\_id, status, notes |  | Biaya dapat ditautkan ke pengeluaran |

**`inventory_items`** dan **`inventory_movements`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| inventory\_items.property\_id, room\_id NULL | FK | Barang di kamar atau gudang |
| inventory\_items.code, name, category | VARCHAR | Mis. Furnitur, Elektronik, Kebersihan |
| inventory\_items.quantity, unit |  |  |
| inventory\_items.condition | ENUM('baik','rusak\_ringan','rusak\_berat') |  |
| inventory\_items.purchase\_date, purchase\_price |  |  |
| inventory\_movements.item\_id, type | ENUM('masuk','keluar','pindah','rusak','hapus') |  |
| inventory\_movements.qty, from\_room\_id, to\_room\_id, notes, user\_id |  | Jejak perpindahan |

**`notifications`, `activity_logs`, `settings`**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| notifications.user\_id, title, message, link, is\_read |  | Notifikasi dalam aplikasi |
| activity\_logs.user\_id, property\_id, module, action, record\_id |  | Jejak audit |
| activity\_logs.old\_values, new\_values | JSON | Data sebelum dan sesudah |
| activity\_logs.ip\_address | VARCHAR(45) |  |
| settings.property\_id NULL, key, value |  | Pengaturan global atau per properti |

### 4.4 Indeks dan Integritas

- Indeks pada `property_id` di semua tabel operasional untuk mempercepat filter per properti.
- Indeks gabungan: `invoices (status, due_date)`, `contracts (status, end_date)`, `payments (invoice_id, status)`, `rooms (property_id, status)`.
- Unik: `users.email`, `rooms (property_id, room_number)`, `contracts.contract_number`, `invoices.invoice_number`, `payments.payment_number`.
- Foreign key `ON DELETE RESTRICT` untuk data keuangan; data penghuni dan kontrak memakai soft delete agar riwayat tetap terjaga.
- Seluruh operasi yang melibatkan beberapa tabel (pembayaran, check-out, pengembalian deposit) dibungkus transaksi database.

## 5. Alur Bisnis

### 5.1 Siklus Kontrak Sewa

```
Calon penghuni → Data penghuni dibuat → Pilih kamar tersedia
   → Kontrak (draft) → Deposit & tagihan pertama diterbitkan
   → Pembayaran terverifikasi → Kontrak AKTIF, kamar = terisi
   → Tagihan bulanan berjalan → (perpanjang / pindah kamar)
   → Kontrak BERAKHIR atau DIBATALKAN → Check-out
   → Deposit diselesaikan → Kamar = tersedia
```

Aturan penting:

- Kontrak tidak dapat dibuat pada kamar yang berstatus `terisi`, `perawatan`, atau `nonaktif`, atau yang periodenya tumpang tindih dengan kontrak aktif lain.
- Kontrak bulanan: tagihan terbit tiap bulan. Kontrak tahunan: dapat ditagih sekaligus (siklus tahunan) atau tetap dicicil bulanan sesuai pengaturan `billing_cycle`.
- Perpanjangan membuat kontrak baru yang tertaut ke kontrak lama, dengan tanggal mulai sehari setelah tanggal berakhir.
- Pindah kamar menutup kontrak lama dan membuat kontrak baru; deposit dipindahkan ke kontrak baru.
- Perintah `spark contract:expire` berjalan harian untuk mengubah kontrak yang melewati `end_date` menjadi `berakhir` dan mengirim pengingat 30 dan 7 hari sebelum berakhir.

### 5.2 Tagihan Otomatis

Penagihan otomatis dijalankan oleh `spark billing:generate` melalui cron setiap hari pukul 01.00.

1. Ambil semua kontrak `aktif` yang `billing_day`-nya sama dengan tanggal hari ini (atau yang periodenya belum ditagih).
2. Untuk tiap kontrak, cek apakah tagihan periode tersebut sudah ada (kunci unik kontrak + bulan + tahun) agar proses aman dijalankan ulang (idempoten).
3. Buat `invoices` dengan item: sewa kamar, biaya tambahan tetap (`contract_services`), serta pemakaian listrik atau air yang belum ditagihkan (`meter_readings`).
4. Hitung `due_date` dari `invoice_due_day` properti, ubah status menjadi `terbit`, lalu kirim notifikasi (aplikasi dan email bila aktif).
5. Catat ringkasan proses (jumlah tagihan dibuat, dilewati, gagal) pada `activity_logs`.

Perintah pendukung `spark invoice:remind` mengirim pengingat H-3 sebelum jatuh tempo dan H+1 setelah jatuh tempo, serta mengubah status tagihan yang terlambat menjadi `jatuh_tempo` dan menambahkan denda sesuai aturan properti.

### 5.3 Tagihan Manual

Pengelola dapat membuat tagihan di luar siklus, misalnya biaya kerusakan, penalti, tagihan listrik tambahan, atau tagihan kontrak tahunan. Formulir mendukung banyak item dinamis (tambah atau hapus baris dengan jQuery), diskon, serta catatan. Tagihan manual dapat disimpan sebagai `draft` sebelum diterbitkan.

### 5.4 Pembayaran dan Verifikasi

```
Penghuni unggah bukti / pengelola input tunai
   → payment = menunggu → Pengelola verifikasi
   → terverifikasi : paid_amount invoice bertambah
        • paid_amount < total  → status invoice = sebagian
        • paid_amount ≥ total → status invoice = lunas
   → ditolak : penghuni diberi notifikasi beserta alasan
```

- Pembayaran tunai yang diinput langsung oleh pengelola otomatis berstatus `terverifikasi`.
- Pembayaran sebagian (cicilan) diperbolehkan; sisa tagihan dihitung otomatis.
- Kuitansi PDF dibuat otomatis setelah pembayaran terverifikasi.
- Pembatalan pembayaran hanya oleh Admin atau Pengelola dan wajib mencantumkan alasan (tercatat di log aktivitas).

### 5.5 Deposit

1. Saat kontrak dibuat, record `deposits` berstatus `belum_dibayar`.
2. Setelah diterima, status menjadi `ditahan` dan tercatat sebagai kewajiban (bukan pendapatan) pada laporan.
3. Saat check-out, pengelola memeriksa kondisi kamar dan inventaris, lalu mengisi potongan (kerusakan atau tunggakan) beserta alasannya.
4. Sisa deposit dikembalikan (`dikembalikan` atau `dikembalikan_sebagian`); deposit yang tidak dikembalikan berstatus `disita` dan diakui sebagai pendapatan lain-lain.
5. Bukti pengembalian dicetak sebagai dokumen PDF.

### 5.6 Keluhan dan Perawatan Fasilitas

```
Penghuni kirim keluhan (foto + deskripsi)  →  status: baru
   → Pengelola menugaskan & mengubah prioritas  →  diproses
   → (opsional) buat maintenance_record + biaya → tercatat sebagai pengeluaran
   → selesai → penghuni mengonfirmasi / memberi rating → ditutup
```

- Setiap perubahan status ditulis di `complaint_updates` sehingga penghuni dapat memantau riwayat penanganan.
- Keluhan berprioritas `darurat` memunculkan peringatan merah di dashboard pengelola.
- Perawatan preventif (servis AC, pembersihan tandon) dijadwalkan berulang dan muncul sebagai pengingat di dashboard.
- Kamar dapat diubah ke status `perawatan` selama perbaikan besar sehingga tidak ditawarkan untuk kontrak baru.

### 5.7 Check-out Penghuni

1. Pengelola memulai proses check-out dari halaman kontrak.
2. Sistem menampilkan tunggakan, daftar inventaris kamar, dan deposit.
3. Pengelola mencentang kondisi barang, mengisi potongan bila ada, lalu mengonfirmasi.
4. Sistem menutup kontrak, menyelesaikan deposit, mengubah status kamar menjadi `tersedia`, menonaktifkan akses portal penghuni (opsional), dan membuat berita acara check-out dalam PDF.

## 6. Spesifikasi Modul Fitur

### 6.1 Dashboard dan Statistik Operasional

**Dashboard Admin (semua properti):**

- Kartu ringkasan: total properti, total kamar, tingkat okupansi (%), pendapatan bulan ini, pengeluaran bulan ini, laba bersih, total tunggakan.
- Grafik garis pendapatan vs pengeluaran 12 bulan terakhir.
- Grafik batang okupansi per properti.
- Tabel peringkat properti berdasarkan pendapatan.
- Daftar aktivitas terbaru (dari `activity_logs`).

**Dashboard Pengelola (per properti):**

- Kartu: kamar tersedia/terisi/perawatan, tagihan jatuh tempo hari ini, tagihan menunggak, pembayaran menunggu verifikasi, keluhan baru.
- Daftar kontrak yang akan berakhir dalam 30 hari.
- Daftar keluhan prioritas tinggi dan jadwal perawatan terdekat.
- Pintasan cepat: tambah penghuni, buat kontrak, catat pembayaran, catat pengeluaran.
- Filter properti (bila mengelola lebih dari satu) dan filter periode.

### 6.2 Manajemen Multi-Properti dan Pengelola

- CRUD properti (nama, alamat, kontak, rekening, aturan denda, tanggal jatuh tempo, tata tertib).
- CRUD akun pengelola: nama, email, telepon, status aktif, serta penugasan ke satu atau banyak properti.
- Pengelola yang memiliki banyak properti memilih properti aktif melalui *property switcher* di navbar; pilihan disimpan di sesi dan diterapkan pada semua query.
- Menonaktifkan properti menyembunyikannya dari pilihan tanpa menghapus riwayat.
- Reset kata sandi pengelola oleh Admin.

### 6.3 Manajemen Kamar, Tipe Kamar, dan Fasilitas

- **Tipe kamar**: nama, harga bulanan dan tahunan, luas, kapasitas, deposit standar, dan fasilitas bawaan.
- **Fasilitas**: master fasilitas kamar dan fasilitas umum dengan ikon.
- **Kamar**: nomor, lantai, tipe, harga khusus (opsional), foto, status, dan catatan.
- Tampilan *grid* denah kamar berwarna (hijau = tersedia, biru = terisi, kuning = perawatan, abu = nonaktif) per lantai; klik kamar membuka panel detail penghuni dan kontrak aktif.
- Tambah kamar massal (misalnya kamar 101–110 sekaligus).
- Validasi: nomor kamar unik per properti; kamar yang masih memiliki kontrak aktif tidak dapat dihapus.

### 6.4 Manajemen Data Penghuni

- Formulir lengkap: identitas (NIK, nama, jenis kelamin, tanggal lahir), kontak, pekerjaan atau institusi, alamat asal, kontak darurat, dan unggah foto KTP.
- Pencarian, filter status (calon, aktif, nonaktif), dan riwayat sewa per penghuni.
- Pembuatan akun portal penghuni langsung dari data penghuni (kata sandi awal dikirim melalui email atau WhatsApp).
- Halaman profil penghuni: kontrak aktif, tagihan, pembayaran, dan keluhan dalam satu tampilan bertab.
- Validasi: NIK 16 digit dan unik per properti; foto maksimal 2 MB (JPG/PNG).

### 6.5 Kontrak Sewa Bulanan dan Tahunan

- Wizard tiga langkah: (1) pilih penghuni, (2) pilih kamar dan jenis kontrak, (3) tinjau biaya, deposit, dan biaya tambahan.
- Perhitungan otomatis tanggal berakhir dari tanggal mulai dan durasi; harga mengambil dari kamar atau tipe kamar dan tetap dapat diubah.
- Dukungan biaya tambahan tetap (WiFi, laundry, parkir) melalui `contract_services`.
- Cetak kontrak ke PDF dengan templat yang dapat disesuaikan (kop properti, pasal, tata tertib).
- Aksi: aktifkan, perpanjang, pindah kamar, akhiri lebih awal, dan batalkan.
- Notifikasi pengingat kontrak yang akan berakhir (30 dan 7 hari).

### 6.6 Tagihan Sewa Otomatis dan Manual

- Daftar tagihan dengan filter periode, status, properti, dan penghuni; badge status berwarna.
- Pembuatan tagihan otomatis oleh jadwal sistem serta tombol *Generate sekarang* untuk periode tertentu (dengan pratinjau sebelum diterbitkan).
- Tagihan manual dengan banyak item, diskon, dan catatan.
- Cetak dan kirim invoice PDF; tautan invoice dapat dibagikan ke penghuni.
- Pencatatan pembacaan meteran listrik dan air, yang otomatis menjadi item tagihan.
- Denda keterlambatan otomatis sesuai aturan properti (tetap atau persentase).

### 6.7 Pencatatan Pembayaran dan Deposit

- Form pembayaran cepat dari halaman tagihan: nominal (bawaan = sisa tagihan), metode, tanggal, dan bukti.
- Antrean verifikasi pembayaran dari penghuni dengan tombol terima atau tolak (disertai alasan).
- Riwayat pembayaran per tagihan dan per penghuni; kuitansi PDF.
- Modul deposit: status, pencatatan penerimaan, potongan, dan pengembalian lengkap dengan bukti dokumen.

### 6.8 Pengeluaran Operasional

- CRUD pengeluaran: tanggal, kategori, deskripsi, vendor, nominal, dan unggah nota.
- Kategori dapat dikelola (listrik, air, internet, gaji, kebersihan, perbaikan, pajak, dan lainnya).
- Filter per properti, kategori, dan rentang tanggal; ringkasan total per kategori dengan grafik donat.
- Pengeluaran perawatan dapat terhubung langsung dengan *maintenance record*.

### 6.9 Keluhan dan Perawatan Fasilitas

- Penghuni membuat keluhan melalui portal (kategori, judul, deskripsi, foto); sistem membuat nomor tiket otomatis.
- Pengelola melihat papan *kanban* (Baru → Diproses → Selesai) atau tampilan tabel, menugaskan penanggung jawab, mengubah prioritas, dan membalas keluhan.
- Riwayat percakapan dan status tampil sebagai *timeline* di sisi penghuni dan pengelola.
- Modul perawatan: jadwal preventif berulang, perbaikan korektif, teknisi, biaya, dan tautan ke pengeluaran.
- Statistik: rata-rata waktu penyelesaian, jumlah keluhan per kategori, dan rating kepuasan.

### 6.10 Manajemen Inventaris

- Daftar barang per properti dan per kamar: kode, nama, kategori, jumlah, kondisi, tanggal dan harga beli.
- Mutasi barang (masuk, keluar, pindah kamar, rusak, dihapuskan) dengan riwayat lengkap.
- Inventaris kamar tercetak pada berita acara check-in dan check-out.
- Peringatan stok minimum untuk barang habis pakai (opsional per barang).
- Impor data awal inventaris dari CSV.

### 6.11 Laporan Keuangan dan Ekspor

Dijelaskan lengkap pada Bagian 11. Ringkasannya: laporan pendapatan, tunggakan, pengeluaran, laba rugi, arus kas, okupansi, deposit, dan inventaris, dengan filter periode dan properti serta ekspor PDF dan CSV.

### 6.12 Portal Mandiri Penghuni

- **Beranda**: kamar saya, status kontrak, tagihan berikutnya, dan pengumuman.
- **Tagihan**: daftar tagihan, detail, unduh invoice PDF.
- **Pembayaran**: unggah bukti transfer, lihat riwayat dan status verifikasi, unduh kuitansi.
- **Keluhan**: buat keluhan baru, pantau status, beri penilaian setelah selesai.
- **Kontrak dan deposit**: lihat dan unduh kontrak, status deposit.
- **Profil**: ubah data kontak, kata sandi, dan kontak darurat.
- Tampilan dioptimalkan untuk ponsel (*mobile first*) dengan navigasi bawah.

### 6.13 Autentikasi dan Hak Akses

- Login dengan email dan kata sandi, fitur lupa kata sandi (tautan reset berbatas waktu), dan opsi *ingat saya*.
- Pengalihan setelah login sesuai peran: Admin → `/admin`, Pengelola → `/manager`, Penghuni → `/tenant`.
- Pembatasan percobaan login (*throttling*) dan penguncian sementara akun setelah gagal berulang.
- Log aktivitas pengguna dapat dilihat oleh Admin.

## 7. Rancangan Routing dan Controller

Seluruh route berada dalam grup berfilter `auth` dan `role`. Penghuni hanya dapat mengakses grup `/tenant`.

| Grup | Prefix | Filter | Contoh Route |
| --- | --- | --- | --- |
| Publik | `/` | – | `GET /login`, `POST /login`, `GET /forgot-password`, `GET /logout` |
| Admin | `/admin` | auth, role:admin | `GET /admin`, `resource /admin/properties`, `resource /admin/managers`, `GET /admin/settings`, `GET /admin/logs` |
| Pengelola | `/manager` | auth, role:admin,pengelola, property.scope | lihat tabel di bawah |
| Penghuni | `/tenant` | auth, role:penghuni | `GET /tenant`, `GET /tenant/invoices`, `POST /tenant/payments`, `resource /tenant/complaints`, `GET /tenant/profile` |
| API internal (AJAX) | `/api` | auth, ajax | `GET /api/rooms/available`, `GET /api/dashboard/stats`, `GET /api/invoices/datatable` |

**Route operasional pengelola (`/manager`):**

| Modul | Route | Controller |
| --- | --- | --- |
| Dashboard | `GET /manager` | `Manager\Dashboard::index` |
| Tipe kamar | `resource /manager/room-types` | `RoomType` |
| Fasilitas | `resource /manager/facilities` | `Facility` |
| Kamar | `resource /manager/rooms`, `POST /manager/rooms/bulk` | `Room` |
| Penghuni | `resource /manager/tenants`, `POST /manager/tenants/(:num)/account` | `Tenant` |
| Kontrak | `resource /manager/contracts`, `POST /manager/contracts/(:num)/renew`, `/terminate`, `/move`, `GET /manager/contracts/(:num)/pdf` | `Contract` |
| Tagihan | `resource /manager/invoices`, `POST /manager/invoices/generate`, `GET /manager/invoices/(:num)/pdf` | `Invoice` |
| Meteran | `resource /manager/meter-readings` | `MeterReading` |
| Pembayaran | `resource /manager/payments`, `POST /manager/payments/(:num)/verify`, `/reject` | `Payment` |
| Deposit | `GET /manager/deposits`, `POST /manager/deposits/(:num)/receive`, `/refund` | `Deposit` |
| Pengeluaran | `resource /manager/expenses`, `resource /manager/expense-categories` | `Expense` |
| Keluhan | `resource /manager/complaints`, `POST /manager/complaints/(:num)/update` | `Complaint` |
| Perawatan | `resource /manager/maintenance` | `Maintenance` |
| Inventaris | `resource /manager/inventory`, `POST /manager/inventory/(:num)/move` | `Inventory` |
| Laporan | `GET /manager/reports/(:segment)`, `GET /manager/reports/(:segment)/export/(pdf\|csv)` | `Report` |

**Format respons AJAX:**

```json
{ "status": "success", "message": "Pembayaran berhasil diverifikasi", "data": { "invoice_status": "lunas" }, "errors": null }
```

## 8. Rancangan Antarmuka (UI/UX)

### 8.1 Prinsip Desain

- **Bersih dan modern**: kartu dengan sudut membulat, bayangan lembut, ruang putih lega, tipografi Inter.
- **Responsif**: *mobile first*; sidebar berubah menjadi menu *drawer* di ponsel, tabel menjadi daftar kartu pada layar kecil.
- **Konsisten**: komponen yang sama dipakai di semua modul (badge status, modal form, toast, konfirmasi hapus).
- **Aksesibel**: kontras warna memadai, label form jelas, navigasi keyboard, dan ukuran target sentuh minimal 44 px.
- **Mode gelap** (opsional) dengan kelas `dark:` bawaan Tailwind.

### 8.2 Sistem Desain

| Elemen | Spesifikasi |
| --- | --- |
| Warna utama | Indigo/Emerald (`primary-600`), latar `slate-50`, teks `slate-800` |
| Status | Hijau = lunas/tersedia, Kuning = sebagian/perawatan, Merah = menunggak/darurat, Biru = terisi/diproses, Abu = nonaktif |
| Tipografi | Inter; judul 24/20/16 px, isi 14 px |
| Komponen | Card, Stat card, Table, Badge, Modal, Drawer, Tabs, Dropdown, Toast, Empty state, Skeleton loader |
| Ikon | Heroicons atau Lucide |
| Breakpoint | `sm` 640, `md` 768, `lg` 1024, `xl` 1280 |

### 8.3 Peta Situs

```
Admin
├── Dashboard global
├── Properti → daftar, tambah, detail
├── Pengelola → daftar, penugasan properti
├── Laporan konsolidasi
├── Pengaturan → umum, templat, kategori, fasilitas
└── Log aktivitas

Pengelola (per properti)
├── Dashboard
├── Kamar → denah, daftar, tipe kamar, fasilitas
├── Penghuni → daftar, detail/profil
├── Kontrak → daftar, wizard, perpanjang, check-out
├── Keuangan → tagihan, pembayaran, deposit, pengeluaran, meteran
├── Pemeliharaan → keluhan, perawatan
├── Inventaris
└── Laporan

Penghuni
├── Beranda
├── Tagihan & pembayaran
├── Keluhan
├── Kontrak & deposit
└── Profil
```

### 8.4 Rancangan Halaman Utama

**a. Halaman Login.** Dua kolom di desktop (ilustrasi dan formulir), satu kolom di ponsel. Berisi email, kata sandi (tombol tampilkan), ingat saya, dan tautan lupa kata sandi.

**b. Dashboard Pengelola.**

```
┌─ Sidebar ─┐ ┌─ Navbar: [Property switcher]  [🔔]  [Profil] ─────┐
│ Dashboard  │ │ [Kamar Terisi] [Tersedia] [Tagihan Jatuh Tempo] [Tunggakan]  │
│ Kamar      │ │ ┌─ Grafik Pendapatan vs Pengeluaran ─┐ ┌─ Okupansi ─┐  │
│ Penghuni   │ │ └───────────────────────────┘ └──────────┘  │
│ Kontrak    │ │ [Kontrak segera berakhir]  [Keluhan prioritas]  [Verifikasi]│
│ Keuangan   │ └─────────────────────────────────────────────────────┘
│ ...        │
└───────────┘
```

**c. Denah Kamar.** Grid kartu kamar per lantai dengan warna status, nomor kamar, nama penghuni, dan tanggal jatuh tempo berikutnya; filter lantai, tipe, dan status; klik membuka panel samping (*drawer*) berisi detail dan aksi cepat.

**d. Form Kontrak (wizard).** Indikator langkah di atas, panel kiri berisi isian, panel kanan berisi ringkasan biaya yang diperbarui langsung dengan jQuery.

**e. Daftar Tagihan.** Kartu ringkasan status di atas (Semua, Terbit, Jatuh Tempo, Lunas), tabel DataTables server-side dengan filter periode, tombol *Generate Tagihan*, dan menu aksi per baris (lihat, catat bayar, cetak, batalkan).

**f. Portal Penghuni (ponsel).** Kartu besar tagihan berikutnya dengan tombol *Bayar Sekarang*, daftar riwayat, tombol melayang untuk keluhan baru, dan navigasi bawah (Beranda, Tagihan, Keluhan, Profil).

### 8.5 Pola Interaksi jQuery

| Kebutuhan | Pendekatan |
| --- | --- |
| Tabel data | DataTables dengan `serverSide: true`, endpoint JSON per modul |
| Modal form | Muat form via AJAX ke modal Tailwind, kirim dengan `$.ajax`, tampilkan galat per kolom |
| Item tagihan dinamis | Template baris dengan klon DOM dan hitung total otomatis |
| Dropdown bertingkat | Properti → tipe kamar → kamar tersedia melalui AJAX |
| Konfirmasi aksi | SweetAlert2 sebelum hapus, batalkan, atau verifikasi |
| Unggah berkas | Pratinjau gambar dan validasi ukuran/tipe di sisi klien |
| Grafik | Chart.js diinisialisasi dari data JSON endpoint dashboard |
| Token CSRF | Dipasang lewat `$.ajaxSetup` pada header setiap permintaan |

## 9. Keamanan Aplikasi

| Aspek | Penerapan |
| --- | --- |
| Autentikasi | Hash kata sandi `password_hash` (bcrypt/argon2), kebijakan kata sandi minimal 8 karakter, reset berbatas waktu, regenerasi ID sesi setelah login |
| Otorisasi | Filter `RoleFilter` pada route dan `PropertyScope` pada model sehingga pengelola tidak dapat membaca properti lain meski mengubah ID di URL (cegah IDOR) |
| CSRF | Proteksi CSRF CI4 aktif; token disisipkan di form dan header AJAX |
| XSS | Seluruh keluaran di-*escape* dengan `esc()`; konten rich text (bila ada) disanitasi |
| SQL Injection | Query Builder dan *prepared statement*; tidak ada query mentah dari input pengguna |
| Unggah berkas | Validasi MIME, ekstensi, dan ukuran; nama berkas diacak; disimpan di `writable/uploads` dan disajikan lewat controller yang memeriksa hak akses, bukan URL publik langsung |
| Throttling | Pembatasan percobaan login dan endpoint sensitif per IP/akun |
| Header keamanan | `X-Frame-Options`, `X-Content-Type-Options`, `Content-Security-Policy`, dan HSTS di server |
| Data pribadi | NIK dan foto KTP hanya terlihat oleh Admin dan Pengelola properti terkait; opsi enkripsi kolom sensitif |
| Audit | Semua aksi penting (ubah harga, batalkan tagihan, verifikasi pembayaran, hapus data) dicatat di `activity_logs` |
| Cadangan | Backup basis data harian otomatis dan cadangan folder unggahan |

**Contoh filter peran (`app/Filters/RoleFilter.php`):**

```php
public function before(RequestInterface $request, $arguments = null)
{
    $user = session()->get('user');
    if (! $user) {
        return redirect()->to('/login');
    }
    if ($arguments && ! in_array($user['role'], $arguments, true)) {
        return redirect()->to('/403');
    }
}
```

**Contoh pembatasan properti pada model:**

```php
public function scopeForUser(array $user): self
{
    if ($user['role'] === 'pengelola') {
        $this->whereIn('property_id', $user['property_ids']);
    }
    return $this;
}
```

## 10. Notifikasi dan Penjadwalan Otomatis

### 10.1 Tugas Terjadwal (Cron)

| Perintah Spark | Jadwal | Fungsi |
| --- | --- | --- |
| `billing:generate` | Harian 01.00 | Menerbitkan tagihan sewa sesuai siklus kontrak |
| `invoice:remind` | Harian 08.00 | Pengingat H-3 dan H+1, memperbarui status `jatuh_tempo`, menambahkan denda |
| `contract:expire` | Harian 00.30 | Mengakhiri kontrak yang lewat tanggal, pengingat 30 dan 7 hari sebelum berakhir |
| `maintenance:remind` | Harian 07.00 | Pengingat jadwal perawatan preventif |
| `backup:db` | Harian 02.00 | Cadangan basis data |

Baris cron di server:

```
* * * * * cd /var/www/kosku && php spark schedule:run >> /dev/null 2>&1
```

### 10.2 Kanal Notifikasi

- **Dalam aplikasi**: ikon lonceng dengan jumlah belum dibaca, disegarkan lewat *polling* AJAX setiap 60 detik.
- **Email**: invoice terbit, pembayaran diverifikasi atau ditolak, pengingat jatuh tempo, perubahan status keluhan.
- **WhatsApp (opsional)**: tautan *click-to-chat* dengan pesan siap kirim; integrasi API pihak ketiga dapat ditambahkan kemudian.

### 10.3 Contoh Layanan Penagihan

```php
public function generateForDate(Time $date): array
{
    $summary = ['created' => 0, 'skipped' => 0, 'failed' => 0];
    $contracts = $this->contractModel->dueForBilling($date);

    foreach ($contracts as $c) {
        if ($this->invoiceModel->existsForPeriod($c->id, $date->month, $date->year)) {
            $summary['skipped']++;
            continue;
        }
        $this->db->transStart();
        $invoiceId = $this->invoiceModel->createFromContract($c, $date);
        $this->itemModel->addRent($invoiceId, $c);
        $this->itemModel->addServices($invoiceId, $c);
        $this->itemModel->addUnbilledMeters($invoiceId, $c);
        $this->db->transComplete();

        $this->db->transStatus() ? $summary['created']++ : $summary['failed']++;
    }
    return $summary;
}
```

## 11. Laporan Keuangan dan Ekspor

### 11.1 Daftar Laporan

| Laporan | Isi | Filter |
| --- | --- | --- |
| Pendapatan sewa | Total tagihan terbit, terbayar, dan sisa per periode, penghuni, kamar | Properti, periode, status |
| Tunggakan (aging) | Tagihan belum lunas dikelompokkan 0–30, 31–60, >60 hari | Properti, tanggal acuan |
| Pembayaran | Seluruh pembayaran terverifikasi, per metode dan per hari | Properti, rentang tanggal, metode |
| Pengeluaran | Total per kategori dan per vendor | Properti, kategori, rentang tanggal |
| Laba rugi | Pendapatan − pengeluaran = laba bersih, per bulan dan per properti | Properti, periode |
| Arus kas | Kas masuk (pembayaran, deposit) dan kas keluar (pengeluaran, pengembalian deposit) | Properti, periode |
| Okupansi | Tingkat hunian, rata-rata lama sewa, kamar kosong | Properti, periode |
| Deposit | Saldo deposit ditahan, dikembalikan, disita | Properti, status |
| Keluhan dan perawatan | Jumlah, kategori, waktu penyelesaian, biaya | Properti, periode |
| Inventaris | Daftar barang, kondisi, dan nilai aset | Properti, kategori, kondisi |

### 11.2 Aturan Perhitungan

- **Pendapatan** diakui berdasarkan pembayaran terverifikasi pada periode laporan (basis kas), dengan opsi tampilan berbasis tagihan (basis akrual).
- **Deposit** ditahan dicatat sebagai kewajiban, bukan pendapatan; baru diakui sebagai pendapatan lain-lain bila disita.
- **Okupansi** = kamar berstatus terisi ÷ total kamar aktif × 100%.
- **Laba bersih** = total pendapatan − total pengeluaran operasional pada periode yang sama.

### 11.3 Ekspor

- **PDF** menggunakan Dompdf dengan templat berkop properti, judul laporan, periode, tabel, ringkasan, dan tanda tangan pengelola. Ukuran A4, orientasi mengikuti jumlah kolom.
- **CSV** memakai pemisah titik koma dengan *BOM* UTF-8 agar terbaca benar di Excel Indonesia.
- Ekspor besar diproses melalui *streaming* agar hemat memori.
- Dokumen transaksi PDF lainnya: invoice, kuitansi, kontrak, berita acara check-out, dan bukti pengembalian deposit.

## 12. Strategi Pengujian

| Jenis | Cakupan | Alat |
| --- | --- | --- |
| Unit test | Perhitungan tagihan, denda, status invoice, status deposit | PHPUnit (bawaan CI4) |
| Feature test | Alur login, pembuatan kontrak, pembayaran, verifikasi | CI4 `FeatureTestTrait` |
| Uji otorisasi | Pengelola tidak bisa mengakses properti lain; penghuni tidak bisa mengakses `/manager` | PHPUnit |
| Uji database | Migrasi naik-turun, integritas FK, seed | `spark migrate:refresh --seed` |
| Uji antarmuka | Responsif pada 360 px, 768 px, dan 1280 px; uji browser utama | Manual + DevTools |
| UAT | Skenario nyata bersama pengelola: kontrak baru, tagihan, pembayaran, keluhan, laporan | Daftar skenario terdokumentasi |

**Skenario uji kritis:** tagihan otomatis tidak ganda saat perintah dijalankan dua kali; pembayaran sebagian lalu pelunasan mengubah status dengan benar; kontrak tumpang tindih ditolak; pengembalian deposit dengan potongan menghasilkan angka yang tepat; ekspor CSV terbuka benar di Excel.

## 13. Deployment dan Lingkungan

- **Server minimum**: PHP 8.1+ (ekstensi intl, mbstring, mysqlnd, gd), MySQL 8 / MariaDB 10.6+, Nginx atau Apache dengan `public/` sebagai *document root*.
- **Lingkungan**: `development`, `staging`, dan `production` dengan berkas `.env` terpisah (tanpa kredensial di repositori).
- **Build aset**: Tailwind CSS dikompilasi dengan CLI (`npx tailwindcss -i input.css -o public/assets/css/app.css --minify`).
- **Langkah rilis**: tarik kode → `composer install --no-dev` → `php spark migrate` → kompilasi aset → bersihkan cache → pasang cron.
- **HTTPS wajib** (Let’s Encrypt), kompresi gzip, dan *caching* aset statis.
- **Pemantauan**: log aplikasi CI4, pemantauan ruang disk unggahan, dan peringatan galat melalui email.

## 14. Rencana Implementasi (Roadmap)

| Fase | Durasi | Cakupan | Hasil |
| --- | --- | --- | --- |
| 1. Fondasi | 2 minggu | Setup proyek, layout Tailwind, autentikasi, peran, filter akses, migrasi dan seed awal | Login dan kerangka tiga peran |
| 2. Master data | 2 minggu | Properti, pengelola, tipe kamar, fasilitas, kamar, penghuni | Data dasar siap dipakai |
| 3. Kontrak dan tagihan | 3 minggu | Kontrak, tagihan manual dan otomatis, meteran, cron, PDF invoice | Siklus penagihan berjalan |
| 4. Pembayaran dan keuangan | 2 minggu | Pembayaran, verifikasi, deposit, pengeluaran, kuitansi | Pencatatan keuangan lengkap |
| 5. Operasional | 2 minggu | Keluhan, perawatan, inventaris, check-out | Pemeliharaan dan aset terkelola |
| 6. Dashboard dan laporan | 2 minggu | Dashboard, grafik, seluruh laporan, ekspor PDF/CSV | Pelaporan lengkap |
| 7. Portal penghuni | 2 minggu | Beranda, tagihan, bayar, keluhan, profil (mobile first) | Layanan mandiri penghuni |
| 8. Pengujian dan rilis | 2 minggu | Uji menyeluruh, UAT, perbaikan, dokumentasi, deployment | Versi 1.0 produksi |

Estimasi total sekitar **17 minggu** untuk satu hingga dua pengembang; dapat dipadatkan bila fase 4–5 dikerjakan paralel.

## 15. Risiko dan Pengembangan Lanjutan

### 15.1 Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Tagihan ganda atau terlewat | Kerugian pendapatan, keluhan penghuni | Kunci unik periode, proses idempoten, ringkasan harian di log |
| Kebocoran data antar properti | Pelanggaran privasi | Filter lapisan model, uji otorisasi otomatis |
| Kehilangan data | Operasional terhenti | Backup harian dan uji pemulihan berkala |
| Pengguna sulit beradaptasi | Aplikasi tidak terpakai | UI sederhana, pelatihan singkat, panduan di dalam aplikasi |
| Perubahan aturan harga atau denda | Tagihan tidak sesuai | Pengaturan per properti, bukan nilai tetap di kode |

### 15.2 Pengembangan Lanjutan

1. Integrasi payment gateway (virtual account, QRIS) dengan rekonsiliasi pembayaran otomatis.
2. Notifikasi WhatsApp otomatis melalui API resmi.
3. Tanda tangan kontrak digital.
4. Aplikasi mobile (PWA) untuk penghuni dan pengelola.
5. Halaman publik pemasaran kamar kosong dan pemesanan daring (*booking*).
6. Integrasi meteran listrik pintar dan sistem akses pintu.
7. Modul akuntansi lengkap (jurnal, neraca) dan ekspor ke perangkat lunak akuntansi.

## 16. Lampiran: Data Awal (Seeder)

- **Akun Admin awal**: satu akun dengan kata sandi yang wajib diganti saat login pertama.
- **Fasilitas**: AC, kipas angin, kamar mandi dalam, kamar mandi luar, kasur, lemari, meja belajar, WiFi, water heater, dapur bersama, parkir motor, parkir mobil, CCTV, laundry.
- **Kategori pengeluaran**: listrik, air, internet, gaji dan upah, kebersihan, perbaikan dan perawatan, perlengkapan, pajak dan retribusi, lain-lain.
- **Kategori keluhan**: fasilitas, kebersihan, keamanan, kebisingan, lainnya.
- **Kategori inventaris**: furnitur, elektronik, perlengkapan kebersihan, perlengkapan kamar mandi, lainnya.
- **Pengaturan bawaan**: tanggal jatuh tempo 5, denda nonaktif, format nomor dokumen (`INV/{YYYY}/{MM}/{SEQ}`, `KTR/...`, `TKT-...`).
