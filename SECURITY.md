# Kebijakan Keamanan

## Dukungan versi

| Versi | Dukungan |
| --- | --- |
| `main` | ✅ Dukungan penuh |

## Laporkan kerentanan

**Jangan buka issue publik untuk kerentanan keamanan.**

Kirim laporan privat melalui **GitHub Security Advisories** repo ini
(*Security* → *Report a vulnerability*), atau lewat email pemilik repo
(`galng` di GitHub) dengan subjek `[KEAMANAN] manajemen-rumah-kos`.

Sertakan:

- Deskripsi kerentanan dan dampaknya (mis. IDOR antar properti, kebocoran data penyewa)
- Langkah reproduksi / PoC
- Versi / commit yang terpengaruh

Target respons: **7 hari kerja**. Kerentanan yang terkonfirmasi akan diperbaiki sebelum diungkap publik.

## Area kritis yang wajib dijaga

Sesuai [`docs/SECURITY_AUDIT_AUTH.md`](docs/SECURITY_AUDIT_AUTH.md):

- **Otorisasi dua lapis** — filter route *dan* scoping query per `property_id` / `tenant_id`
- **MFA TOTP** dan backup code untuk akun `admin` & `pengelola`
- **Sesi, CSRF, dan rate limit** pada login, lupa sandi, dan MFA
- **Integritas keuangan** — pembayaran & refund deposit dalam satu transaksi DB
- **Upload file** hanya lewat `FileUploader`, disajikan lewat controller yang mengecek izin
- **`.env`** tidak pernah dikirim ke repo; gunakan `.env.example`
