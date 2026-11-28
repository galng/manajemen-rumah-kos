# Kontribusi

Terima kasih sudah ingin berkontribusi! Proyek ini adalah aplikasi manajemen rumah kos
berbahasa Indonesia, jadi **seluruh teks UI, pesan validasi, dan nilai enum ditulis dalam Bahasa Indonesia**.

## Mulai

```bash
git clone https://github.com/galng/manajemen-rumah-kos.git
cd manajemen-rumah-kos
composer install
cp .env.example .env          # isi kredensial database
php spark migrate
php spark db:seed DatabaseSeeder
npm install && npm run build
```

Jalankan pengujian sebelum mengirim PR:

```bash
php vendor/bin/phpunit
npm run build
```

## Aturan kontribusi

1. **Skema database hanya lewat migration.** Jangan mengedit migration yang sudah terpakai — buat file
   `YYYY-MM-DD-NNNNNN_NamaPerubahan.php` baru.
2. **Otorisasi dua lapis.** Setiap route baru wajib punya filter (`auth`, `role:…`, `property.scope`) **dan**
   query yang di-scope per `property_id` / `tenant_id`. Hindari IDOR dengan mengubah ID di URL.
3. **Enum dan teks Indonesia.** Contoh: status kamar `tersedia/terisi/perawatan/nonaktif`,
   status invoice `draft/terbit/sebagian/lunas/jatuh_tempo/batal`.
4. **Amplop respons AJAX konsisten:** `{ status, message, data, errors }`.
5. **Keuangan idempoten.** Pembuatan tagihan harus aman dijalankan berulang (unique key kontrak + periode).
6. **Uang** disimpan sebagai `DECIMAL(14,2)`, zona waktu `Asia/Jakarta`.
7. **Ekspor CSV** memakai pemisah `;` dan UTF-8 BOM.
8. **Upload file** melewati `App\Libraries\FileUploader` — jangan menyajikan `writable/uploads` langsung.
9. Konsisten dengan gaya kode sekitar (PSR-12, 4 spasi, tanpa komentar berlebihan).

## Alur kerja

1. Fork + buat branch: `git checkout -b fitur/nama-perubahan`
2. Commit yang jelas: `tambah pembayaran tunai via PaymentService`
3. Pastikan `php vendor/bin/phpunit` lulus
4. Buka Pull Request menggunakan template yang tersedia
5. Issue dan PR dibahas di GitHub

## Laporkan bug

Gunakan template **Laporkan bug** dan sertakan log dari `writable/logs/` (hapus data sensitif).
