<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Kebijakan MFA (Multi-Factor Authentication) wajib.
 *
 * Role yang terdaftar DI SINI wajib mengaktifkan TOTP:
 *  - Setelah login mereka diarahkan ke /mfa/setup bila belum aktif.
 *  - MfaFilter mengarahkan ke /mfa/setup bila mencoba mengakses
 *    grup route /admin atau /manager tanpa MFA aktif.
 *  - MFA tidak dapat dinonaktifkan untuk role ini.
 *
 * Env (pisah koma): mfa.requiredRoles = admin,pengelola
 */
class Mfa extends BaseConfig
{
    /** Role yang wajib mengaktifkan MFA TOTP. */
    public array $requiredRoles = ['admin', 'pengelola'];
}
