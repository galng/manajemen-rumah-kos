<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * Lapisan kedua otorisasi properti.
 *
 * Memastikan sesi memiliki property_id aktif dan property tersebut
 * memang menjadi tanggung jawab pengguna (IDOR guard).
 * Pilihan pengguna disimpan lewat POST /api/property-switch.
 */
class PropertyScopeFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            return redirect()->to('/login');
        }

        $db          = db_connect();
        $currentId   = session()->get('property_id');

        if ($user['role'] === 'pengelola') {
            $ids = $db->table('property_managers')
                ->where('user_id', $user['id'])
                ->get()
                ->getResultArray();

            $ids = array_map(static fn ($r) => (int) $r['property_id'], $ids);

            if ($ids === []) {
                // Belum ditugaskan ke properti mana pun — izinkan masuk
                // (halaman akan menampilkan keadaan kosong).
                return null;
            }

            if ($currentId !== null && in_array((int) $currentId, $ids, true)) {
                return null;
            }

            // Properti pertama menjadi default.
            session()->set('property_id', $ids[0]);

            return null;
        }

        if ($user['role'] === 'admin') {
            if ($currentId !== null) {
                $exists = $db->table('properties')
                    ->where('id', (int) $currentId)
                    ->get()
                    ->getRow();

                if ($exists) {
                    return null;
                }
            }

            $first = $db->table('properties')
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()
                ->getRow();

            if ($first) {
                session()->set('property_id', (int) $first->id);
            } else {
                session()->remove('property_id');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
