<?php

namespace App\Libraries;

use CodeIgniter\Database\Database;
use CodeIgniter\I18n\Time;

/**
 * SecurityService — inti keamanan identitas dan akses.
 *
 * Tanggung jawab:
 *  - MFA TOTP (generate secret, verify kode 6 digit, generate backup codes)
 *  - CAPTCHA challenge (buat token, verifikasi token sisi server)
 *  - Rate limit login (berbasis IP dan email, simpan ke DB)
 *  - Catatan percobaan login (login_attempts)
 *
 * Semua data sensitif (secret TOTP, backup code hash) disimpan di server.
 */
class SecurityService
{
    protected $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    // ------------------------------------------------------------------
    // MFA TOTP
    // ------------------------------------------------------------------

    /** Generate rahasia TOTP (base32 RFC 4648, 160 bit) untuk satu user. */
    public function generateTotpSecret(): string
    {
        // 20 byte random → 32 karakter base32 (standar authenticator app)
        return base32_encode(random_bytes(20));
    }

    /** Simpan rahasia TOTP (belum diaktifkan hingga diverifikasi). */
    public function saveTotpSecret(int $userId, string $secret): void
    {
        $now = Time::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $exists = $this->db->table('user_totp')->where('user_id', $userId)->get()->getRow();

        if ($exists) {
            $this->db->table('user_totp')->where('user_id', $userId)->update([
                'totp_secret'   => $secret,
                'totp_enabled'  => 0,
                'totp_verified_at' => null,
                'updated_at'    => $now,
            ]);
        } else {
            $this->db->table('user_totp')->insert([
                'user_id'        => $userId,
                'totp_secret'    => $secret,
                'totp_enabled'   => 0,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }

    /** Aktifkan MFA TOTP setelah verifikasi berhasil. Kembalikan kode pemulihan (plain, tampilkan sekali). */
    public function enableTotp(int $userId): array
    {
        $now = Time::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $this->db->table('user_totp')->where('user_id', $userId)->update([
            'totp_enabled'   => 1,
            'totp_verified_at' => $now,
            'updated_at'     => $now,
        ]);

        return $this->generateBackupCodes($userId);
    }

    /** Nonaktifkan MFA TOTP. */
    public function disableTotp(int $userId): void
    {
        $this->db->table('user_totp')->where('user_id', $userId)->update([
            'totp_enabled'   => 0,
            'totp_verified_at' => null,
            'updated_at'     => Time::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        $this->db->table('user_backup_codes')->where('user_id', $userId)->delete();
    }

    /** Cek apakah MFA TOTP aktif untuk user. */
    public function isTotpEnabled(int $userId): bool
    {
        $row = $this->db->table('user_totp')
            ->where('user_id', $userId)
            ->where('totp_enabled', 1)
            ->get()->getRow();

        return $row !== null;
    }

    /** Verifikasi kode TOTP 6 digit (berlaku untuk baris secret apa pun status aktifnya). */
    public function verifyTotp(int $userId, string $code): bool
    {
        // Ambil baris secret tanpa syarat totp_enabled: fase setup menyimpan
        // secret dengan enabled=0 dan verifikasi setup harus bisa lulus.
        // Gerbang status aktif ditangani pemanggil (isTotpEnabled) — Auth::login,
        // MfaFilter, dan Mfa::verify memeriksanya sebelum memanggil method ini.
        $row = $this->db->table('user_totp')
            ->where('user_id', $userId)
            ->get()->getRow();

        if (! $row) {
            return false;
        }

        $secret = $row->totp_secret;

        // Validasi window ±30 detik (1 interval TOTP)
        $now    = (int) floor(time() / 30);
        $codes  = $this->generateTotpCodes($secret, $now);

        if (in_array($code, $codes, true)) {
            return true;
        }

        // Cek backup code
        return $this->verifyBackupCode($userId, $code);
    }

    /** Generate daftar kode TOTP untuk window saat ini ±1. */
    private function generateTotpCodes(string $secret, int $timeStep): array
    {
        $codes = [];
        for ($offset = -1; $offset <= 1; $offset++) {
            $codes[] = $this->oathTotp($secret, $timeStep + $offset);
        }
        return $codes;
    }

    /** Implementasi OATH TOTP (RFC 6238) — rahasia didekode base32 RFC 4648. */
    private function oathTotp(string $secret, int $timeStep): string
    {
        $key    = base32_decode($secret);
        $time   = pack('N', 0) . pack('N', $timeStep);
        $hash   = hash_hmac('sha1', $time, $key, true);

        $offset = ord(substr($hash, -1)) & 0x0F;
        $binary = substr($hash, $offset, 4);
        $value  = unpack('Nint', $binary)['int'] & 0x7FFFFFFF;

        return str_pad($value % 1000000, 6, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------------------
    // Backup codes
    // ------------------------------------------------------------------

    /**
     * Generate 8 kode pemulihan sekali pakai, simpan sebagai hash.
     *
     * @return list<string> Kode plain-text — HANYA ditampilkan sekali ke user.
     */
    private function generateBackupCodes(int $userId): array
    {
        $now = Time::now('Asia/Jakarta')->format('Y-m-d H:i:s');
        $codes = [];
        $plain = [];

        // Bersihkan kode lama (regenerasi)
        $this->db->table('user_backup_codes')->where('user_id', $userId)->delete();

        for ($i = 0; $i < 8; $i++) {
            $code = bin2hex(random_bytes(4)); // 8 karakter hex
            $plain[] = $code;
            $codes[] = [
                'user_id'   => $userId,
                'code_hash' => password_hash($code, PASSWORD_ARGON2ID),
                'used_at'   => null,
                'created_at'=> $now,
            ];
        }

        $this->db->table('user_backup_codes')->insertBatch($codes);

        return $plain;
    }

    /** Verifikasi backup code, tandai sebagai digunakan jika cocok. */
    public function verifyBackupCode(int $userId, string $code): bool
    {
        $rows = $this->db->table('user_backup_codes')
            ->where('user_id', $userId)
            ->where('used_at IS NULL')
            ->get()->getResult();

        foreach ($rows as $row) {
            if (password_verify($code, $row->code_hash)) {
                $this->db->table('user_backup_codes')->where('id', $row->id)->update([
                    'used_at' => Time::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
                ]);
                return true;
            }
        }

        return false;
    }

    /** Ambil backup codes plain-text (hanya saat generate pertama kali). */
    public function getBackupCodesPlain(int $userId): array
    {
        // Digunakan hanya saat generate, tidak disimpan plain.
        return [];
    }

    // ------------------------------------------------------------------
    // CAPTCHA challenge
    // ------------------------------------------------------------------

    /** Buat token CAPTCHA sementara (verifikasi sisi server). */
    public function createCaptchaToken(string $ipAddress, int $ttlSeconds = 300): string
    {
        $token = bin2hex(random_bytes(32));
        $expires = Time::now('Asia/Jakarta')->addSeconds($ttlSeconds)->format('Y-m-d H:i:s');

        $this->db->table('captcha_challenges')->insert([
            'token'       => $token,
            'ip_address'  => $ipAddress,
            'verified'    => 0,
            'expires_at'  => $expires,
            'created_at'  => Time::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    /** Verifikasi token CAPTCHA. Kembalikan true jika valid dan belum digunakan. */
    public function verifyCaptchaToken(string $token, string $ipAddress): bool
    {
        $row = $this->db->table('captcha_challenges')
            ->where('token', $token)
            ->where('ip_address', $ipAddress)
            ->where('verified', 0)
            ->where('expires_at >', Time::now('Asia/Jakarta')->format('Y-m-d H:i:s'))
            ->get()->getRow();

        if (! $row) {
            return false;
        }

        $this->db->table('captcha_challenges')->where('id', $row->id)->update(['verified' => 1]);
        return true;
    }

    // ------------------------------------------------------------------
    // CAPTCHA — Cloudflare Turnstile (verifikasi sisi server)
    // ------------------------------------------------------------------

    /**
     * Verifikasi token Turnstile (`cf-turnstile-response`) ke siteverify
     * Cloudflare. Selalu dipanggil dari server — bukan mempercayai status
     * dari JavaScript.
     */
    public function verifyTurnstile(string $response, ?string $remoteIp = null): bool
    {
        if ($response === '') {
            return false;
        }

        $config = config('Captcha');
        if ($config->turnstileSecretKey === '') {
            return false;
        }

        $payload = [
            'secret'   => $config->turnstileSecretKey,
            'response' => $response,
        ];
        if ($remoteIp !== null && $remoteIp !== '') {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $client   = service('curlrequest');
            $http     = $client->post($config->turnstileVerifyUrl, $payload, [
                'http_errors' => false,
                'timeout'     => 5,
            ]);
            $body = json_decode((string) $http->getBody(), true);
        } catch (\Throwable $e) {
            log_message('error', 'Turnstile verify gagal: ' . $e->getMessage());

            return false;
        }

        return is_array($body) && ! empty($body['success']);
    }

    /** Apakah Turnstile sudah dikonfigurasi (site key + secret key terisi)? */
    public function turnstileConfigured(): bool
    {
        $config = config('Captcha');

        return $config->turnstileSiteKey !== '' && $config->turnstileSecretKey !== '';
    }

    // ------------------------------------------------------------------
    // Kebijakan MFA per role
    // ------------------------------------------------------------------

    /** Role yang wajib mengaktifkan MFA (TOTP). */
    public function isMfaRequiredFor(string $role): bool
    {
        $required = config('Mfa')->requiredRoles;

        // Env (mfa.requiredRoles = admin,pengelola) masuk sebagai string koma.
        if (is_string($required)) {
            $required = array_filter(array_map('trim', explode(',', $required)));
        }

        return is_array($required) && in_array($role, $required, true);
    }

    // ------------------------------------------------------------------
    // Login attempts audit
    // ------------------------------------------------------------------

    /** Catat percobaan login ke database. */
    public function recordLoginAttempt(
        int $userId,
        string $email,
        string $ipAddress,
        ?string $userAgent,
        bool $success,
        ?string $reason = null,
        bool $mfaUsed = false,
        bool $captchaUsed = false
    ): void {
        $this->db->table('login_attempts')->insert([
            'user_id'      => $userId,
            'email'        => $email,
            'ip_address'   => $ipAddress,
            'user_agent'   => $userAgent,
            'success'      => $success ? 1 : 0,
            'reason'       => $reason,
            'mfa_used'     => $mfaUsed ? 1 : 0,
            'captcha_used' => $captchaUsed ? 1 : 0,
            'created_at'   => Time::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);
    }

    /** Hitung gagal login per IP dalam window waktu. */
    public function countFailedByIp(string $ipAddress, int $windowSeconds = 900): int
    {
        $since = Time::now('Asia/Jakarta')->addSeconds(-$windowSeconds)->format('Y-m-d H:i:s');

        return (int) $this->db->table('login_attempts')
            ->where('ip_address', $ipAddress)
            ->where('success', 0)
            ->where('created_at >=', $since)
            ->countAllResults();
    }

    /** Hitung gagal login per email dalam window waktu. */
    public function countFailedByEmail(string $email, int $windowSeconds = 900): int
    {
        $since = Time::now('Asia/Jakarta')->addSeconds(-$windowSeconds)->format('Y-m-d H:i:s');

        return (int) $this->db->table('login_attempts')
            ->where('email', $email)
            ->where('success', 0)
            ->where('created_at >=', $since)
            ->countAllResults();
    }
}

// Helper base32 RFC 4648 untuk rahasia TOTP (kompatibel Google Authenticator/Authy)
if (! function_exists('base32_encode')) {
    function base32_encode(string $data): string
    {
        $chars   = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary  = '';
        $output  = '';

        foreach (str_split($data) as $byte) {
            $binary .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0');
            }
            $output .= $chars[bindec($chunk)];
        }

        return $output;
    }
}

if (! function_exists('base32_decode')) {
    function base32_decode(string $base32): string
    {
        $chars   = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary  = '';
        $output  = '';

        foreach (str_split(strtoupper($base32)) as $char) {
            $pos = strpos($chars, $char);
            if ($pos === false) {
                continue; // lewati padding '=' dan karakter tidak valid
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        foreach (str_split($binary, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $output .= chr(bindec($chunk));
            }
        }

        return $output;
    }
}
