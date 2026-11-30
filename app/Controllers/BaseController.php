<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Database\BaseBuilder;
use Psr\Log\LoggerInterface;

/**
 * Dasar semua controller: sesi pengguna, cakupan properti,
 * respons JSON seragam, dan pencatatan log aktivitas.
 */
abstract class BaseController extends Controller
{
    protected $request;
    protected $response;
    protected $session;
    protected $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->request  = $request;
        $this->response = $response;
        $this->session  = service('session');
        $this->db       = db_connect();

        helper(['app', 'form', 'url']);
    }

    // ------------------------------------------------------------------
    // Sesi pengguna
    // ------------------------------------------------------------------

    protected function user(): array
    {
        return $this->session->get('user') ?? [];
    }

    protected function userId(): ?int
    {
        $user = $this->user();

        return isset($user['id']) ? (int) $user['id'] : null;
    }

    protected function role(): string
    {
        return $this->user()['role'] ?? '';
    }

    /**
     * Session lifecycle enforcement (idle + absolute timeout).
     *
     * Admin: idle 5–10 menit, absolute 8 jam.
     * Pengelola/penghuni: idle 15 menit, absolute 8 jam.
     *
     * Jika session kedaluwarsa, hancurkan dan kembalikan false.
     * Jika masih valid, perbarui last_activity dan kembalikan true.
     */
    protected function checkSessionLifecycle(): bool
    {
        $user = $this->user();

        if (empty($user)) {
            return true; // Tidak ada session untuk dicek
        }

        $now = time();

        $idleTimeout   = ($user['role'] === 'admin') ? 600 : 900;   // admin 10 menit, lainnya 15 menit
        $absoluteTimeout = 28800; // 8 jam untuk semua

        $createdAt  = $this->session->get('session_created_at') ?? $now;
        $lastActive = $this->session->get('session_last_activity') ?? $now;

        if (($now - $lastActive) > $idleTimeout || ($now - $createdAt) > $absoluteTimeout) {
            $this->session->destroy();
            return false;
        }

        $this->session->set('session_last_activity', $now);
        return true;
    }

    /** Simpan fingerprint ringan (user agent + IP awal) untuk deteksi anomali. */
    protected function recordSessionFingerprint(): void
    {
        $session = $this->session;
        $fingerprint = md5($this->request->getUserAgent() . '|' . $this->request->getIPAddress());

        if ($session->get('session_fingerprint') === null) {
            $session->set('session_fingerprint', $fingerprint);
        }
    }

    // ------------------------------------------------------------------
    // Cakupan properti (lorus kedua otorisasi)
    // ------------------------------------------------------------------

    /** ID properti aktif pada sesi (null bila admin belum memilih / belum ada data). */
    protected function propertyId(): ?int
    {
        $id = $this->session->get('property_id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Daftar ID properti yang boleh diakses pengguna saat ini.
     * Admin: null = semua properti. Pengelola: daftar penugasan. Penghuni: propertinya.
     *
     * @return array<int>|null null berarti "tanpa batas" (admin)
     */
    protected function accessiblePropertyIds(): ?array
    {
        $user = $this->user();

        if (($user['role'] ?? '') === 'admin') {
            return null;
        }

        if (($user['role'] ?? '') === 'pengelola') {
            $rows = $this->db->table('property_managers')
                ->where('user_id', (int) $user['id'])
                ->get()
                ->getResultArray();

            return array_map(static fn ($r) => (int) $r['property_id'], $rows);
        }

        // penghuni
        $tenant = $this->db->table('tenants')
            ->where('user_id', (int) ($user['id'] ?? 0))
            ->get()
            ->getRow();

        return $tenant ? [(int) $tenant->property_id] : [];
    }

    /**
     * Terapkan cakupan properti pada query builder.
     *
     * $column menyesuaikan kunci tabel: 'property_id' untuk tabel operasional,
     * 'id' untuk tabel properties itu sendiri.
     */
    protected function scopeProperty(BaseBuilder $builder, string $alias = '', string $column = 'property_id'): BaseBuilder
    {
        $ids    = $this->accessiblePropertyIds();
        $column = ($alias !== '' ? $alias . '.' : '') . $column;

        if ($ids === null) {
            return $builder; // admin: semua properti
        }

        if ($ids === []) {
            return $builder->whereIn($column, [-1]); // tidak ada properti yang boleh diakses
        }

        return $builder->whereIn($column, $ids);
    }

    /**
     * Pastikan record tertentu milik properti yang boleh diakses.
     * Mengembalikan true bila AMAN (boleh dilanjutkan).
     */
    protected function assertProperty(array $row): bool
    {
        if (! isset($row['property_id'])) {
            return true;
        }

        $ids = $this->accessiblePropertyIds();

        if ($ids === null) {
            return true;
        }

        return in_array((int) $row['property_id'], $ids, true);
    }

    // ------------------------------------------------------------------
    // Respons AJAX
    // ------------------------------------------------------------------

    protected function success(?string $message = null, $data = null, int $code = 200)
    {
        return $this->response->setStatusCode($code)->setJSON(api_success($message, $data));
    }

    protected function error(string $message, ?array $errors = null, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(api_error($message, $errors));
    }

    protected function validationError(array $errors, string $message = 'Data belum valid')
    {
        return $this->error($message, $errors, 422);
    }

    /** Apakah klien mengharapkan respons JSON (AJAX / Accept: application/json)? */
    protected function wantsJson(): bool
    {
        return $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest'
            || str_contains($this->request->getHeaderLine('Accept'), 'application/json');
    }

    // ------------------------------------------------------------------
    // Log aktivitas
    // ------------------------------------------------------------------

    protected function logActivity(
        string $module,
        string $action,
        ?int $recordId = null,
        ?array $old = null,
        ?array $new = null,
        ?int $propertyId = null
    ): void {
        $this->db->table('activity_logs')->insert([
            'user_id'     => $this->userId(),
            'property_id' => $propertyId,
            'module'      => $module,
            'action'      => $action,
            'record_id'   => $recordId,
            'old_values'  => $old !== null ? json_encode($old) : null,
            'new_values'  => $new !== null ? json_encode($new) : null,
            'ip_address'  => service('request')->getIPAddress(),
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    // ------------------------------------------------------------------
    // Notifikasi dalam aplikasi
    // ------------------------------------------------------------------

    protected function notify(int $userId, string $title, string $message, ?string $link = null): void
    {
        $this->db->table('notifications')->insert([
            'user_id'    => $userId,
            'title'      => $title,
            'message'    => $message,
            'link'       => $link,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Notifikasi ke semua pengelola sebuah properti + admin. */
    protected function notifyProperty(int $propertyId, string $title, string $message, ?string $link = null): void
    {
        $managerIds = $this->db->table('property_managers')
            ->where('property_id', $propertyId)
            ->get()
            ->getResultArray();
        $managerIds = array_map(static fn ($r) => (int) $r['user_id'], $managerIds);

        $adminIds = $this->db->table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->get()
            ->getResultArray();
        $adminIds = array_map(static fn ($r) => (int) $r['id'], $adminIds);

        foreach (array_unique(array_merge($managerIds, $adminIds)) as $uid) {
            $this->notify($uid, $title, $message, $link);
        }
    }
}
