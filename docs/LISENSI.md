# Lisensi & Prosedur Pemberian Lisensi

Panduan lengkap sistem lisensi KosKu: ketentuan, cara menerbitkan kode lisensi
**setelah pembayaran diterima**, cara pembeli mengaktifkannya, serta cara
mencabut/mengubah/menghapus lisensi.

> Berkas hukum: [`LICENSE`](../LICENSE) — **dilarang mengubah atau menghapus
> isi lisensi tersebut**; perubahan hanya dengan izin tertulis pemilik
> (hubungi via [Issues](https://github.com/galng/manajemen-rumah-kos/issues)).

---

## 1. Cara kerja (ringkas)

| Komponen | Fungsi |
| --- | --- |
| [`LICENSE`](../LICENSE) | Ketentuan hukum — tidak boleh diubah/diedit siapa pun tanpa izin pemilik. |
| `licenses` (tabel DB) | Catatan penerbitan (pemilik) & status aktivasi (pembeli): `diterbitkan`, `aktif`, `dicabut`. |
| Kode lisensi `LIC-…` | Kunci aktivasi mandiri: memuat checksum + masa berlaku di dalamnya (lihat §5). |
| Gerbang lisensi (`LicenseFilter`) | Bila tidak ada lisensi aktif, seluruh halaman aplikasi terkunci dan diarahkan ke halaman lisensi. |
| Halaman **Lisensi** (admin) | Status, form aktivasi, penerbitan kunci, ubah/cabut/hapus. |
| `php spark license:issue` | Menerbitkan kunci dari terminal (untuk pemilik yang menjual). |

**Prinsip:** hak pakai Source Code hanya diberikan lewat kode lisensi yang
diterbitkan pemilik **setelah pembayaran**. Tanpa kode yang valid, aplikasi
terkunci (login saja tidak cukup).

---

## 2. Prosedur pemberian lisensi (setelah pembayaran diterima)

Langkah untuk **pemilik / penjual**:

1. **Verifikasi pembayaran** — pastikan dana masuk (transfer, payment gateway,
   dsb.) sesuai paket lisensi yang disepakati.
2. **Catat pesanan** — nama pembeli, email, paket/hari masa berlaku, dan no.
   invoice pembayaran.
3. **Terbitkan kode lisensi** — salah satu cara:

   **Opsi A — via halaman admin** (disarankan):
   - Buka menu **Lisensi** (sidebar admin) → `​/admin/licenses`.
   - Isi *Terbitkan Kode Lisensi Baru*: nama pelanggan, email, masa berlaku
     (hari; `0` = selamanya), catatan (mis. no. invoice).
   - Klik **Terbitkan Kode** — kode `LIC-…` muncul di tabel, tombol **Salin**.

   **Opsi B — via terminal (spark):**

   ```bash
   php spark license:issue "Nama Pembeli" --email=pembeli@contoh.id \
        --days=365 --notes="INV-2026-001"
   ```

   Opsi: `--days=365` masa berlaku (default 365, `0` = selamanya),
   `--aktif` menandai langsung aktif (hanya untuk instalasi sendiri/demo).

4. **Kirim kode ke pembeli** — gunakan template email di §3.
5. **Arsipkan** — baris lisensi tercatat di tabel `licenses` (dan
   `activity_logs` bila via halaman admin) sebagai bukti penerbitan.

Pembeli kemudian **mengaktifkan sendiri** di instalasinya (§4). Pemilik tidak
perlu akses ke server pembeli.

---

## 3. Template email ke pembeli

```
Subjek: Lisensi KosKu Anda — kode aktivasi

Halo [Nama Pembeli],

Terima kasih atas pembayaran lisensi KosKu Anda.

  Kode lisensi : LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX
  Masa berlaku  : [365 hari / selamanya] (s/d [tanggal])
  No. invoice  : [nomor]

CARA MENGAKTIFKAN
  1. Buka aplikasi, masuk sebagai admin.
  2. Buka menu Lisensi (sidebar) — atau akses /admin/licenses.
  3. Tempel kode di atas pada kolom "Kode Lisensi", klik Aktifkan Lisensi.
  4. Selesai — seluruh menu terbuka.

Catatan:
  - Kode bersifat rahasia; jangan dibagikan ke pihak lain.
  - Berkas LICENSE tidak boleh diubah/dihapus. Perubahan ketentuan hanya
    dengan menghubungi kami (lihat berkas LICENSE, pasal 2.4).
  - Sebagai pemegang lisensi berbayar, Anda memperoleh hak penuh atas
    salinan Anda: source code & lisensi boleh diedit dan dihapus sesuai
    perjanjian tertulis kami (pasal 3 LICENSE).

Terima kasih,
[Pemilik KosKu]
```

---

## 4. Cara pembeli mengaktifkan lisensi

1. Masuk ke aplikasi sebagai **admin** (halaman login tetap terbuka tanpa
   lisensi; setelah masuk, aplikasi diarahkan ke halaman **Lisensi**).
2. Buka menu **Lisensi** → tempel kode → klik **Aktifkan Lisensi**.
3. Kartu status berubah hijau: *Lisensi Aktif* (kode, pelanggan, masa berlaku).
4. Seluruh menu admin, pengelola, dan penghuni kembali normal.

Halaman status publik untuk peran selain admin: **`/lisensi`** — menampilkan
alasan penguncian dan kontak pemilik.

> **Uji coba tanpa lisensi (hanya untuk pengembangan):** setel
> `License.enabled = false` di `.env`. Jangan gunakan di produksi.

---

## 5. Detail teknis kunci

- Format: `LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX` (32 karakter Crockford base32:
  `0-9` + `A-Z` tanpa `I`, `L`, `O`, `U`).
- 20 karakter pertama = payload: **28 bit** hari kedaluwarsa sejak epoch
  (`0` = selamanya) + **72 bit** acak; 4 karakter terakhir = **checksum
  HMAC-SHA256** dengan rahasia `Config\License::$secret`.
- Kunci divalidasi tanpa internet (offline) — memuat masa berlaku di dalamnya.
- Status pada tabel `licenses`:
  - `diterbitkan` — dibuat, belum pernah diaktifkan;
  - `aktif` — terpasang & berlaku (dicek ulang saat kedaluwarsa);
  - `dicabut` — dicabut pemilik; kunci tidak bisa diaktifkan lagi.
- Aksi tercatat di `activity_logs` dengan modul `lisensi`
  (`lisensi_diterbitkan`, `lisensi_diaktifkan`, `lisensi_diubah`,
  `lisensi_dicabut`, `lisensi_dihapus`).

### Ubah / cabut / hapus lisensi

| Aksi | Cara | Efek |
| --- | --- | --- |
| Ubah data (pelanggan, masa berlaku, catatan) | Halaman Lisensi → **Ubah** | Baris diperbarui; masa berlaku baru berlaku untuk pemeriksaan berikutnya. |
| Cabut | Halaman Lisensi → **Cabut** | Status `dicabut`; pengguna dengan kunci tersebut **terkunci kembali**. |
| Hapus | Halaman Lisensi → **Hapus** | Baris dihapus permanen; bila itu lisensi aktif, aplikasi kembali terkunci. |

Semua aksi admin hanya dapat diakses role `admin` dan tercatat di log aktivitas.

### Konfigurasi (`.env`)

```ini
License.enabled = true     # false = matikan gerbang (HANYA untuk tes lokal)
License.secret = …         # mengubahnya membuat SEMUA kunci lama tidak valid
License.contact = https://github.com/galng/manajemen-rumah-kos/issues
```

---

## 6. Batasan yang jujur (baca ini)

- Sistem ini adalah **lapisan kontrol + dasar hukum**, **bukan DRM mutlak**.
  Source code terbuka selalu bisa dimodifikasi orang yang berniat melanggar —
  itulah sebabnya ketentuan larangan ada di [`LICENSE`](../LICENSE) dan
  pelanggaran adalah pelanggaran hak cipta yang dapat dituntut.
- Kunci divalidasi **offline** di instalasi pembeli; rahasia checksum ada di
  source code (`Config\License::$secret`). Mengganti rahasia/kode sumber untuk
  membuka gerbang termasuk pelanggaran pasal 2 LICENSE.
- Untuk keamanan lebih tinggi, ganti `License.secret` secara berkala —
  kunci lama dengan rahasia lama otomatis tidak valid.

---

## 7. FAQ

**Apakah pembeli boleh menghapus berkas LICENSE?**
Tidak. Berkas lisensi wajib utuh. Pembeli berbayar memperoleh hak *memodifikasi
source code dan ketentuan pada instalasinya sesuai perjanjian tertulis*
(pasal 3), tetapi penghapusan berkas LICENSE dari salinan yang beredar tetap
dilarang tanpa izin pemilik.

**Bagaimana kalau kunci hilang?**
Pemilik bisa menerbitkan ulang (baris lama boleh dihapus/dicabut lalu terbitkan
baru) — pembeli cukup memasukkan kunci baru.

**Bisa masa berlaku diperpanjang?**
Ya — **Ubah** pada halaman Lisensi (isi *Berlaku Sampai*), atau terbitkan kunci
baru berisi masa berlaku baru.

**Berapa lama proses pemberian lisensi?**
Penerbitan & pengiriman kode hanya beberapa menit setelah pembayaran
diverifikasi; aktivasi di sisi pembeli instan (offline).
