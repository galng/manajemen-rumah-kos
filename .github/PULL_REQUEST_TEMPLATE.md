## Ringkasan perubahan
Jelaskan apa yang diubah dan mengapa.

## Tipe perubahan
- [ ] Perbaikan bug
- [ ] Fitur baru
- [ ] Perubahan skema database (**wajib lewat migration baru**)
- [ ] Dokumentasi / refactor

## Checklist
- [ ] Skema DB hanya berubah lewat file migration baru (tidak mengedit migration lama)
- [ ] Query yang membaca data sudah di-scope per `property_id` / `tenant_id` (tidak ada IDOR)
- [ ] Nilai enum dan teks UI tetap berbahasa Indonesia
- [ ] Respons AJAX memakai amplop `{ status, message, data, errors }`
- [ ] `php vendor/bin/phpunit` lulus lokal
- [ ] `npm run build` dijalankan bila ada perubahan kelas Tailwind
- [ ] Dokumentasi (`README.md` / `docs/`) diperbarui bila ada perubahan perilaku

## Uji
Cara mereproduksi / menguji perubahan ini.

## Issue terkait
Closes #
