<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi lisensi aplikasi (KosKu Proprietary License).
 *
 * Dapat di-override lewat .env, contoh:
 *   License.enabled = false   # hanya untuk pengembangan/tes lokal
 *   License.secret = rahasia  # ganti agar kunci lama tidak valid
 *   License.contact = mailto:halo@contoh.id
 */
class License extends BaseConfig
{
    /**
     * Gerbang lisensi aktif.
     * Matikan HANYA untuk pengembangan/tes lokal — jangan di produksi.
     */
    public bool $enabled = true;

    /**
     * Rahasia checksum kunci lisensi.
     * Mengubahnya membuat semua kunci lama tidak valid — lakukan hanya
     * atas instruksi pemilik lisensi (lihat docs/LISENSI.md).
     */
    public string $secret = 'KosKu-L1c3nse-2026-RAHASIA';

    /**
     * Cara menghubungi pembuat untuk perubahan lisensi / kunci baru.
     */
    public string $contact = 'https://github.com/galng/manajemen-rumah-kos/issues';
}
