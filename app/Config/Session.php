<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Session\Handlers\DatabaseHandler;

/**
 * Konfigurasi session yang di-hardening (server-side, database).
 *
 * Browser hanya menyimpan session ID acak dalam cookie HttpOnly + Secure + SameSite=Strict.
 * Data sesi (identitas, hak akses, role) disimpan sepenuhnya di server (tabel ci_sessions).
 * Tidak ada identitas atau role yang tersimpan di browser.
 */
class Session extends BaseConfig
{
    public string $driver = DatabaseHandler::class;

    public string $cookieName = 'KOS_SESSION_ID';

    public int $expiration = 1800; // idle timeout 15 menit

    public string $savePath = 'ci_sessions'; // nama tabel untuk DatabaseHandler

    public bool $matchIP = true; // deteksi perubahan IP (risk-based)

    public int $timeToUpdate = 300; // regenerate ID setiap 5 menit

    public bool $regenerateDestroy = true;
}
