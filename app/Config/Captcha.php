<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi CAPTCHA (Cloudflare Turnstile).
 *
 * Verifikasi SELALU dilakukan di sisi server (SecurityService::verifyTurnstile),
 * bukan menerima status sukses dari JavaScript.
 *
 * Jika site key / secret key kosong, aplikasi memakai tantangan alternatif
 * (soal aritmetika sederhana di sesi) agar alur login tetap terlindungi
 * pada lingkungan development.
 *
 * Env:
 *   captcha.turnstileSiteKey   = 0x4AAAAAAA...
 *   captcha.turnstileSecretKey = 0x4AAAAAAA...
 */
class Captcha extends BaseConfig
{
    /** Aktifkan perlindungan CAPTCHA (adaptive: muncul setelah gagal berulang). */
    public bool $enabled = true;

    /** Cloudflare Turnstile site key (kosong = pakai tantangan alternatif). */
    public string $turnstileSiteKey = '';

    /** Cloudflare Turnstile secret key — diverifikasi di server. */
    public string $turnstileSecretKey = '';

    /** Endpoint verifikasi siteverify Cloudflare. */
    public string $turnstileVerifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Jumlah gagal login sebelum CAPTCHA diminta (per IP atau per email). */
    public int $threshold = 3;

    /** Masa berlaku tantangan CAPTCHA (detik). */
    public int $ttl = 300;
}
