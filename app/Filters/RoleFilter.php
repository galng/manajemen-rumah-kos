<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * Cek peran sesuai daftar argumen, contoh: role:admin,pengelola
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            return $this->deny($request, '/login');
        }

        if ($arguments && ! in_array($user['role'], $arguments, true)) {
            return $this->deny($request, '/403');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function deny(RequestInterface $request, string $path)
    {
        $uri = (string) $request->getUri();

        if (str_starts_with($uri, '/api/') || $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki akses ke fitur ini.',
                    'data'    => null,
                    'errors'  => null,
                ]);
        }

        return redirect()->to($path);
    }
}
