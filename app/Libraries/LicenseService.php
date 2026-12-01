<?php

namespace App\Libraries;

use Config\License as LicenseConfig;

/**
 * Lisensi aplikasi (license key).
 *
 * Format kunci: LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX
 *   - 20 karakter payload (5-bit per karakter):
 *       28 bit pertama = hari kedaluwarsa sejak epoch (0 = selamanya),
 *       72 bit sisanya  = acak.
 *   - 4 karakter checksum = 20 bit pertama HMAC-SHA256(payload, secret).
 *
 * Kunci mandiri: dapat diverifikasi tanpa baris di database (memuat masa
 * berlaku di dalamnya), sehingga pembeli cukup menempelkan kode hasil
 * pembelian untuk mengaktifkan. Baris di tabel `licenses` menyimpan status
 * (diterbitkan / aktif / dicabut) agar penerbit dapat mencabut & menghapus.
 *
 * Catatan jujur: ini lapisan KONTROL, bukan DRM mutlak — sumber terbuka
 * selalu bisa dimodifikasi orang yang berniat melanggar. Ketentuan hukum ada
 * di berkas LICENSE; perubahan hanya melalui pembuat (lihat docs/LISENSI.md).
 */
class LicenseService
{
    public const STATUS_ISSUED = 'diterbitkan';
    public const STATUS_ACTIVE = 'aktif';
    public const STATUS_REVOKED = 'dicabut';

    /**
     * Alfabet Crockford base32 (32 karakter): 0-9 + A-Z tanpa I, L, O, U
     * agar mudah dibaca & disalin (tanpa huruf mirip angka).
     */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const PREFIX = 'LIC';

    private LicenseConfig $config;

    public function __construct(?LicenseConfig $config = null)
    {
        $this->config = $config ?? config(LicenseConfig::class);
    }

    // ------------------------------------------------------------------
    // Pembuatan & pembacaan kunci
    // ------------------------------------------------------------------

    /**
     * Hasilkan kunci lisensi baru.
     *
     * @param int $days masa berlaku dalam hari (0 = selamanya)
     */
    public function generate(int $days = 0): string
    {
        $days        = max(0, min($days, 200000));
        $expireDays  = $days > 0 ? intdiv(time(), 86400) + $days : 0;
        $payload     = $this->encodePayload($expireDays, random_bytes(9));

        return $this->format($payload . $this->checksum($payload));
    }

    /** Susun 24 karakter badan kunci menjadi LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX. */
    public function format(string $body): string
    {
        return self::PREFIX . '-' . implode('-', str_split($body, 5));
    }

    /** Normalisasi input pengguna → 24 karakter badan (tanpa tanda hubung / prefix). */
    public function normalize(string $key): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $key));

        if (str_starts_with($clean, self::PREFIX)) {
            $clean = substr($clean, 3);
        }

        return $clean;
    }

    /** Validasi format + checksum kunci. */
    public function isValidFormat(string $key): bool
    {
        $body = $this->normalize($key);
        if (strlen($body) !== 24) {
            return false;
        }

        $payload = substr($body, 0, 20);
        $check   = substr($body, 20);

        if ($this->decodeDays($payload) === null) {
            return false;
        }

        return hash_equals($this->checksum($payload), $check);
    }

    /** Masa berlaku hasil decode kunci ('Y-m-d H:i:s', null = selamanya). */
    public function expiryFromKey(string $key): ?string
    {
        if (! $this->isValidFormat($key)) {
            return null;
        }

        return $this->expiryFromBody($this->normalize($key));
    }

    // ------------------------------------------------------------------
    // Status instalasi
    // ------------------------------------------------------------------

    /**
     * Status lisensi instalasi ini.
     *
     * @return array{valid: bool, reason: ?string, row: ?array}
     *               reason: belum_aktif|dicabut|kedaluwarsa|manipulasi
     */
    public function status(): array
    {
        if (! $this->config->enabled) {
            return ['valid' => true, 'reason' => null, 'row' => null];
        }

        $db = db_connect();

        $aktif = $db->table('licenses')
            ->where('status', self::STATUS_ACTIVE)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        if ($aktif !== null) {
            if (! $this->isValidFormat($aktif['license_key'])) {
                return ['valid' => false, 'reason' => 'manipulasi', 'row' => $aktif];
            }
            if ($aktif['expires_at'] !== null && strtotime($aktif['expires_at']) < time()) {
                return ['valid' => false, 'reason' => 'kedaluwarsa', 'row' => $aktif];
            }

            return ['valid' => true, 'reason' => null, 'row' => $aktif];
        }

        $terakhir = $db->table('licenses')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

        if ($terakhir !== null && $terakhir['status'] === self::STATUS_REVOKED) {
            return ['valid' => false, 'reason' => 'dicabut', 'row' => $terakhir];
        }

        return ['valid' => false, 'reason' => 'belum_aktif', 'row' => $terakhir];
    }

    /**
     * Aktifkan kunci pada instalasi ini (membuat baris bila belum ada).
     *
     * @return array{ok: bool, message: string, row: ?array}
     */
    public function activate(string $key, ?int $userId = null): array
    {
        if (! $this->isValidFormat($key)) {
            return [
                'ok'      => false,
                'message' => 'Kode lisensi tidak valid. Pastikan ditulis lengkap, contoh LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX.',
                'row'     => null,
            ];
        }

        $db    = db_connect();
        $body  = $this->normalize($key);
        $canon = $this->format($body);
        $now   = date('Y-m-d H:i:s');
        $exp   = $this->expiryFromBody($body);

        $row = $db->table('licenses')->where('license_key', $canon)->get()->getRowArray();

        if ($row !== null) {
            if ($row['status'] === self::STATUS_REVOKED) {
                return [
                    'ok'      => false,
                    'message' => 'Kode lisensi telah dicabut oleh penerbit. Hubungi pembuat aplikasi.',
                    'row'     => $row,
                ];
            }

            $db->table('licenses')->where('id', (int) $row['id'])->update([
                'status'       => self::STATUS_ACTIVE,
                'activated_at' => $row['activated_at'] ?? $now,
                'expires_at'   => $row['expires_at'] ?? $exp,
                'revoked_at'   => null,
                'updated_at'   => $now,
            ]);

            $row = $db->table('licenses')->where('id', (int) $row['id'])->get()->getRowArray();

            return ['ok' => true, 'message' => 'Lisensi berhasil diaktifkan.', 'row' => $row];
        }

        $db->table('licenses')->insert([
            'license_key'    => $canon,
            'customer_name'  => null,
            'customer_email' => null,
            'status'         => self::STATUS_ACTIVE,
            'expires_at'     => $exp,
            'activated_at'   => $now,
            'revoked_at'     => null,
            'notes'          => 'Diaktifkan pada instalasi ini',
            'issued_by'      => $userId,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $row = $db->table('licenses')->where('license_key', $canon)->get()->getRowArray();

        return ['ok' => true, 'message' => 'Lisensi berhasil diaktifkan.', 'row' => $row];
    }

    /**
     * Terbitkan kunci baru untuk pembeli berbayar (dicatat di instalasi ini).
     *
     * @return array{ok: bool, message: string, key: ?string, row: ?array}
     */
    public function issue(
        string $customerName,
        ?string $customerEmail,
        int $days,
        ?string $notes = null,
        ?int $userId = null
    ): array {
        if (trim($customerName) === '') {
            return ['ok' => false, 'message' => 'Nama pelanggan wajib diisi.', 'key' => null, 'row' => null];
        }

        $key = $this->generate($days);
        $now = date('Y-m-d H:i:s');
        $db  = db_connect();

        $db->table('licenses')->insert([
            'license_key'    => $key,
            'customer_name'  => trim($customerName),
            'customer_email' => $customerEmail !== null && $customerEmail !== '' ? trim($customerEmail) : null,
            'status'         => self::STATUS_ISSUED,
            'expires_at'     => $this->expiryFromBody($this->normalize($key)),
            'activated_at'   => null,
            'revoked_at'     => null,
            'notes'          => $notes !== null && $notes !== '' ? trim($notes) : null,
            'issued_by'      => $userId,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $row = $db->table('licenses')->where('license_key', $key)->get()->getRowArray();

        return ['ok' => true, 'message' => 'Kode lisensi berhasil diterbitkan.', 'key' => $key, 'row' => $row];
    }

    /** Pesan status berbahasa Indonesia untuk ditampilkan. */
    public function reasonText(?string $reason): string
    {
        return match ($reason) {
            'kedaluwarsa' => 'Masa berlaku lisensi telah habis.',
            'dicabut'     => 'Lisensi telah dicabut oleh penerbit.',
            'manipulasi'  => 'Data lisensi tidak sah (berubah di luar aplikasi).',
            default       => 'Aplikasi belum diaktifkan dengan kode lisensi.',
        };
    }

    // ------------------------------------------------------------------
    // Enkripsi payload
    // ------------------------------------------------------------------

    /** 100 bit → 20 karakter base32 (28 bit hari + 72 bit acak). */
    private function encodePayload(int $expireDays, string $random9): string
    {
        $bits = sprintf('%028b', $expireDays);

        foreach (str_split($random9) as $ch) {
            $bits .= sprintf('%08b', ord($ch));
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[(int) bindec($chunk)];
        }

        return $out;
    }

    /** 20 karakter payload → hari kedaluwarsa; null bila bukan karakter alfabet. */
    private function decodeDays(string $payload): ?int
    {
        if (strlen($payload) !== 20) {
            return null;
        }

        $bits = '';
        foreach (str_split($payload) as $ch) {
            $i = strpos(self::ALPHABET, $ch);
            if ($i === false) {
                return null;
            }
            $bits .= sprintf('%05b', $i);
        }

        return (int) bindec(substr($bits, 0, 28));
    }

    /** 24 karakter badan → masa berlaku; null bila selamanya. */
    private function expiryFromBody(string $body): ?string
    {
        $days = $this->decodeDays(substr($body, 0, 20));

        if ($days === null || $days <= 0) {
            return null;
        }

        return date('Y-m-d H:i:s', $days * 86400);
    }

    /** 4 karakter checksum dari 20 bit pertama HMAC-SHA256. */
    private function checksum(string $payload): string
    {
        $hex = substr(hash_hmac('sha256', $payload, $this->config->secret), 0, 5);
        $val = (int) hexdec($hex);

        $out = '';
        for ($i = 3; $i >= 0; $i--) {
            $out .= self::ALPHABET[($val >> (5 * $i)) & 31];
        }

        return $out;
    }
}
