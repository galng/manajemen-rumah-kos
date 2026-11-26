<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * Wajib login. Permintaan AJAX mendapat 401 JSON, sisanya diarahkan ke /login.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            if ($this->wantsJson($request)) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                        'data'    => null,
                        'errors'  => null,
                    ]);
            }

            session()->set('redirect_after_login', (string) $request->getUri());

            return redirect()->to('/login');
        }

        // Session lifecycle enforcement (idle + absolute timeout)
        // Gunakan service session langsung (tidak bisa instantiate controller di filter).
        $now = time();
        $role = $user['role'] ?? '';
        $idleTimeout   = ($role === 'admin') ? 600 : 900;
        $absoluteTimeout = 28800;

        $createdAt  = session()->get('session_created_at') ?? $now;
        $lastActive = session()->get('session_last_activity') ?? $now;

        if (($now - $lastActive) > $idleTimeout || ($now - $createdAt) > $absoluteTimeout) {
            session()->destroy();

            if ($this->wantsJson($request)) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi telah kedaluwarsa. Silakan masuk kembali.',
                        'data'    => null,
                        'errors'  => null,
                    ]);
            }

            return redirect()->to('/login?expired=1');
        }

        session()->set('session_last_activity', $now);

        if (! empty($user['is_active']) === false) {
            session()->destroy();

            return redirect()->to('/login?disabled=1');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function wantsJson(RequestInterface $request): bool
    {
        $uri = (string) $request->getUri();

        if (str_starts_with($uri, '/api/')) {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        $xhr    = $request->getHeaderLine('X-Requested-With');

        return str_contains($accept, 'application/json') || $xhr === 'XMLHttpRequest';
    }
}
