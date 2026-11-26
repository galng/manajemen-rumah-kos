<?php

namespace App\Libraries;

use CodeIgniter\Database\Database;

/**
 * PermissionService — RBAC + permission (hak akses di server).
 *
 * Menyembunyikan menu di UI BUKAN pengamanan; setiap aksi controller
 * harus memeriksa permission di server melalui kelas ini.
 *
 * Permission ditetapkan per role. Contoh permission:
 *  - properties.view, properties.create, properties.edit, properties.delete
 *  - rooms.view, rooms.create, rooms.edit, rooms.delete, rooms.bulk
 *  - tenants.view, tenants.create, tenants.edit, tenants.delete
 *  - contracts.view, contracts.create, contracts.edit, contracts.delete,
 *    contracts.activate, contracts.terminate, contracts.move, contracts.checkout
 *  - invoices.view, invoices.create, invoices.edit, invoices.delete,
 *    invoices.publish, invoices.cancel, invoices.generate
 *  - payments.view, payments.verify, payments.reject, payments.cancel
 *  - deposits.view, deposits.receive, deposits.deduct, deposits.refund
 *  - expenses.view, expenses.create, expenses.edit, expenses.delete
 *  - complaints.view, complaints.create, complaints.updateStatus
 *  - maintenance.view, maintenance.create, maintenance.edit, maintenance.delete
 *  - inventory.view, inventory.create, inventory.edit, inventory.delete,
 *    inventory.move, inventory.adjust, inventory.import
 *  - reports.view, reports.export
 *  - users.view, users.create, users.edit, users.delete
 *  - settings.view, settings.edit
 *  - logs.view
 *  - mfa.manage (manage own MFA)
 *  - mfa.admin (manage other users' MFA)
 */
class PermissionService
{
    protected $db;

    /** Role → daftar permission yang dimiliki. */
    protected array $rolePermissions = [
        'admin' => [
            '*', // admin memiliki semua permission
        ],
        'pengelola' => [
            'properties.view',
            'rooms.view', 'rooms.create', 'rooms.edit', 'rooms.delete', 'rooms.bulk', 'rooms.status',
            'tenants.view', 'tenants.create', 'tenants.edit', 'tenants.account', 'tenants.photo',
            'contracts.view', 'contracts.create', 'contracts.edit', 'contracts.activate',
            'contracts.terminate', 'contracts.move', 'contracts.checkout', 'contracts.pdf',
            'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.publish',
            'invoices.cancel', 'invoices.generate', 'invoices.pdf',
            'payments.view', 'payments.verify', 'payments.reject', 'payments.cancel',
            'deposits.view', 'deposits.receive', 'deposits.deduct', 'deposits.refund', 'deposits.pdf',
            'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete',
            'complaints.view', 'complaints.create', 'complaints.updateStatus',
            'maintenance.view', 'maintenance.create', 'maintenance.edit', 'maintenance.delete',
            'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',
            'inventory.move', 'inventory.adjust', 'inventory.import',
            'reports.view', 'reports.export',
            'mfa.manage',
        ],
        'penghuni' => [
            'invoices.view', 'invoices.pdf',
            'payments.create', 'payments.view', 'payments.receipt',
            'complaints.view', 'complaints.create', 'complaints.rate',
            'contracts.view', 'contracts.pdf',
            'profile.view', 'profile.edit', 'profile.password',
        ],
    ];

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Cek apakah user dengan role tertentu memiliki permission.
     * Admin ('*') otomatis lulus semua.
     */
    public function hasPermission(string $role, string $permission): bool
    {
        $perms = $this->rolePermissions[$role] ?? [];

        // Admin punya semua
        if (in_array('*', $perms, true)) {
            return true;
        }

        return in_array($permission, $perms, true);
    }

    /**
     * Dapatkan semua permission untuk suatu role.
     */
    public function getPermissions(string $role): array
    {
        return $this->rolePermissions[$role] ?? [];
    }

    /**
     * Cakupan properti: admin = semua (null), pengelola = daftar penugasan,
     * penghuni = properti tempat menempati.
     *
     * @return array<int>|null null berarti "tanpa batas" (admin)
     */
    public function accessiblePropertyIds(array $user): ?array
    {
        $role = $user['role'] ?? '';

        if ($role === 'admin') {
            return null;
        }

        if ($role === 'pengelola') {
            $rows = $this->db->table('property_managers')
                ->where('user_id', (int) ($user['id'] ?? 0))
                ->get()->getResultArray();

            return array_map(static fn ($r) => (int) $r['property_id'], $rows);
        }

        // penghuni
        $tenant = $this->db->table('tenants')
            ->where('user_id', (int) ($user['id'] ?? 0))
            ->where('deleted_at', null)
            ->get()->getRow();

        return $tenant ? [(int) $tenant->property_id] : [];
    }

    /**
     * Dapatkan daftar role yang tersedia.
     */
    public function getRoles(): array
    {
        return ['admin', 'pengelola', 'penghuni'];
    }
}
