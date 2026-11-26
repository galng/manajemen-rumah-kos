<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use App\Libraries\SecurityService;

/**
 * MFAFilter — memastikan user telah menyelesaikan verifikasi MFA
 * sebelum mengakses fitur sensitif (admin/pengelola aksi keuangan, settings, logs, dll).
 *
 * Sesi menyimpan 'mfa_verified' => true setelah TOTP/backup code diverifikasi.
 * Filter akan melewati jika MFA tidak aktif untuk user, atau jika sudah diverifikasi.
 */
class MfaFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            return null; // AuthFilter yang menangani
        }

        // Jika request ke endpoint MFA sendiri, lewati (hindari loop)
        $uri = (string) $request->getUri();
        if (str_contains($uri, '/mfa/')) {
            return null;
        }

        $security = new SecurityService();
        $totpEnabled = $security->isTotpEnabled((int) $user['id']);

        // Role wajib MFA (admin/pengelola) belum mengaktifkan TOTP
        // → paksa ke halaman setup sebelum mengakses route ini.
        if (! $totpEnabled && $security->isMfaRequiredFor($user['role'] ?? '')) {
            session()->set('mfa_redirect_after', $uri);

            if ($this->wantsJson($request)) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'MFA wajib diaktifkan untuk akun ini.',
                        'data'    => ['mfa_setup_required' => true],
                        'errors'  => ['mfa' => 'MFA setup required.'],
                    ]);
            }

            return redirect()->to('/mfa/setup');
        }

        // Jika MFA tidak aktif untuk user, lewati
        if (! $totpEnabled) {
            return null;
        }

        // Jika sudah diverifikasi MFA di sesi ini, lewati
        if (session()->get('mfa_verified') === true) {
            return null;
        }

        // Belum diverifikasi — arahkan ke halaman verifikasi MFA
        session()->set('mfa_redirect_after', $uri);

        if ($this->wantsJson($request)) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Verifikasi MFA diperlukan.',
                    'data'    => null,
                    'errors'  => ['mfa' => 'MFA verification required.'],
                ]);
        }

        return redirect()->to('/mfa/verify');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function wantsJson(RequestInterface $request): bool
    {
        $accept = $request->getHeaderLine('Accept');
        $xhr    = $request->getHeaderLine('X-Requested-With');

        return str_contains($accept, 'application/json') || $xhr === 'XMLHttpRequest';
    }
}
