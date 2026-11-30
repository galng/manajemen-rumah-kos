<?php

namespace App\Controllers;

use App\Libraries\SecurityService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Mfa — pengaturan dan verifikasi Multi-Factor Authentication (TOTP).
 *
 * Alur:
 *  1. /mfa/setup — generate secret + QR code, simpan (belum aktif)
 *  2. /mfa/verify-setup — verifikasi kode 6 digit, aktifkan MFA, tampilkan backup codes
 *  3. /mfa/verify — verifikasi MFA saat login (jika wajib)
 *  4. /mfa/disable — nonaktifkan MFA (perlu verifikasi kode saat ini)
 *  5. /mfa/backup-codes — generate ulang backup codes
 *
 * Catatan: Endroid QR Code library perlu diinstall via composer,
 * atau bisa diganti dengan QR code API eksternal (google chart) untuk v1.0.
 */
class Mfa extends BaseController
{
    public function setup()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        $security = new SecurityService();

        // Jika MFA sudah aktif, arahkan ke manage
        if ($security->isTotpEnabled((int) $user['id'])) {
            return redirect()->to('/mfa/manage');
        }

        // Generate secret baru
        $secret = $security->generateTotpSecret();
        $security->saveTotpSecret((int) $user['id'], $secret);

        // Buat URL otpauth untuk QR code (Google Authenticator kompatibel)
        $email = urlencode($user['email']);
        $otpauth = 'otpauth://totp/KosKu:' . $email . '?secret=' . $secret . '&issuer=KosKu';

        // QR code dirender lokal di browser (qrcodejs2) — tanpa API eksternal.
        return view('mfa/setup', [
            'secret'  => $secret,
            'otpauth' => $otpauth,
            'email'   => $user['email'],
        ]);
    }

    public function verifySetup()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        if ($this->request->is('post')) {
            $code = (string) $this->request->getPost('code');

            $security = new SecurityService();

            if ($security->verifyTotp((int) $user['id'], $code)) {
                $backupCodes = $security->enableTotp((int) $user['id']);

                // Regenerate session (privilege change)
                $this->session->regenerate();

                // User baru saja membuktikan kepemilikan TOTP → tandai sesi terverifikasi
                session()->set('mfa_verified', true);

                // Kode pemulihan ditampilkan SEKALI lewat halaman backup-codes
                $this->session->set('mfa_backup_codes', $backupCodes);

                $this->logActivity('mfa', 'enabled', (int) $user['id']);

                if ($this->wantsJson()) {
                    return $this->success('MFA berhasil diaktifkan. Simpan kode pemulihan dengan aman.', [
                        'redirect' => '/mfa/backup-codes',
                    ]);
                }

                return redirect()->to('/mfa/backup-codes')->with('success', 'MFA berhasil diaktifkan. Simpan kode pemulihan dengan aman.');
            }

            if ($this->wantsJson()) {
                return $this->error('Kode verifikasi salah.', ['code' => 'Kode verifikasi salah.'], 401);
            }

            return view('mfa/verify-setup', ['error' => 'Kode verifikasi salah.']);
        }

        return view('mfa/verify-setup');
    }

    public function verify()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        $security = new SecurityService();

        // Jika MFA tidak aktif
        if (! $security->isTotpEnabled((int) $user['id'])) {
            // Role wajib MFA → tetap diarahkan ke setup (jangan lewat)
            if ($security->isMfaRequiredFor($user['role'] ?? '')) {
                return redirect()->to('/mfa/setup');
            }

            return redirect()->to(session()->get('mfa_redirect_after') ?: $this->homeFor($user['role']));
        }

        // Jika sudah diverifikasi, lanjutkan.
        // 'mfa_verified' TIDAK boleh dihapus di sini: MfaFilter membacanya pada
        // setiap request — menghapusnya membuat /admin → /mfa/verify berputar.
        if (session()->get('mfa_verified') === true) {
            $target = session()->get('mfa_redirect_after');
            session()->remove('mfa_redirect_after');

            return redirect()->to($target ?: $this->homeFor($user['role']));
        }

        if ($this->request->is('post')) {
            $code = (string) $this->request->getPost('code');

            if ($security->verifyTotp((int) $user['id'], $code)) {
                session()->set('mfa_verified', true);
                $this->session->regenerate();

                $this->logActivity('mfa', 'verified', (int) $user['id']);

                $target = session()->get('mfa_redirect_after');
                session()->remove('mfa_redirect_after');

                $home = $target ?: $this->homeFor($user['role']);

                if ($this->wantsJson()) {
                    return $this->success('Verifikasi MFA berhasil.', ['redirect' => $home]);
                }

                return redirect()->to($home);
            }

            if ($this->wantsJson()) {
                return $this->error('Kode verifikasi salah.', ['code' => 'Kode verifikasi salah.'], 401);
            }

            return view('mfa/verify', ['error' => 'Kode verifikasi salah.']);
        }

        return view('mfa/verify');
    }

    public function manage()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        $security = new SecurityService();

        return view('mfa/manage', [
            'totpEnabled' => $security->isTotpEnabled((int) $user['id']),
        ]);
    }

    public function disable()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        if ($this->request->is('post')) {
            $code = (string) $this->request->getPost('code');

            $security = new SecurityService();

            // Role wajib MFA (admin/pengelola) tidak boleh menonaktifkan MFA
            if ($security->isMfaRequiredFor($user['role'] ?? '')) {
                return redirect()->to('/mfa/manage')->with('error', 'MFA tidak dapat dinonaktifkan untuk peran ini.');
            }

            if ($security->verifyTotp((int) $user['id'], $code)) {
                $security->disableTotp((int) $user['id']);
                $this->session->regenerate();

                $this->logActivity('mfa', 'disabled', (int) $user['id']);

                return redirect()->to('/mfa/manage')->with('success', 'MFA telah dinonaktifkan.');
            }

            return redirect()->to('/mfa/manage')->with('error', 'Kode verifikasi salah.');
        }

        return redirect()->to('/mfa/manage');
    }

    public function backupCodes()
    {
        $user = $this->session->get('user');
        if (! $user) {
            return redirect()->to('/login');
        }

        // Konfirmasi penyimpanan → hapus kode dari sesi (hanya tampil sekali)
        if ($this->request->is('post')) {
            $this->session->remove('mfa_backup_codes');

            return redirect()->to('/mfa/manage')->with('success', 'Kode pemulihan telah disimpan. Jangan bagikan kepada siapa pun.');
        }

        $codes = $this->session->get('mfa_backup_codes');

        return view('mfa/backup-codes', [
            'backupCodes' => is_array($codes) ? $codes : null,
        ]);
    }

    private function homeFor(string $role): string
    {
        return match ($role) {
            'admin'    => '/admin',
            'pengelola'=> '/manager',
            'penghuni' => '/tenant',
            default    => '/login',
        };
    }
}
