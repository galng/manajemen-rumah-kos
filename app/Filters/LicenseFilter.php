<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gerbang lisensi (lorus tambahan).
 *
 * Bila lisensi tidak valid, seluruh halaman aplikasi terkunci:
 *   - admin  diarahkan ke /admin/licenses untuk memasukkan kunci,
 *   - peran lain diarahkan ke /lisensi (info hubungi pembuat),
 *   - permintaan AJAX mendapat 403 dengan amplop JSON standar.
 *
 * Pengecualian (lihat Config\Filters $globals['except']):
 *   auth (login/lupa sandi), mfa/*, admin/licenses*, lisensi, logout, 403, 404.
 */
class LicenseFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $config = config(\Config\License::class);

        if (! $config->enabled) {
            return null;
        }

        $user = session()->get('user');

        // Belum masuk — biarkan AuthFilter yang menangani.
        if (! $user) {
            return null;
        }

        $status = service('license')->status();

        if ($status['valid']) {
            return null;
        }

        $path    = '/' . trim($request->getUri()->getRoutePath(), '/');
        $allowed = ['/admin/licenses', '/lisensi', '/mfa'];

        foreach ($allowed as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return null;
            }
        }

        $message = service('license')->reasonText($status['reason']);

        if ($this->wantsJson($request)) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'status'  => 'error',
                    'message' => $message,
                    'data'    => ['reason' => $status['reason']],
                    'errors'  => null,
                ]);
        }

        session()->setFlashdata('error', $message);

        if (($user['role'] ?? '') === 'admin') {
            return redirect()->to('/admin/licenses');
        }

        return redirect()->to('/lisensi');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada tindakan setelah respons.
    }

    private function wantsJson(RequestInterface $request): bool
    {
        if ($request->isAJAX()) {
            return true;
        }

        $accept = (string) $request->getHeaderLine('Accept');

        return str_contains($accept, 'application/json');
    }
}
