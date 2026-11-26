<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Dashboard pengelola — ringkasan satu properti aktif
 * (kamar, keuangan, tunggakan, keluhan, kontrak & perawatan).
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db         = $this->db;
        $pid        = $this->activePropertyId();
        $inPid      = $pid === null ? [-1] : [$pid];
        $today      = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $property = $db->table('properties')->whereIn('id', $inPid)->get()->getRowArray();

        // --------------------------------------------------------------
        // Kamar & okupansi (kamar aktif = bukan nonaktif)
        // --------------------------------------------------------------
        $activeRooms = (int) $db->table('rooms')->whereIn('property_id', $inPid)
            ->whereNotIn('status', ['nonaktif'])->countAllResults();
        $filledRooms = (int) $db->table('rooms')->whereIn('property_id', $inPid)
            ->where('status', 'terisi')->countAllResults();
        $occupancy   = $activeRooms > 0 ? round($filledRooms / $activeRooms * 100, 1) : 0;

        // Penghuni properti ini (pembayaran tidak punya property_id)
        $tenantIds = array_map(
            static fn ($t) => (int) $t['id'],
            $db->table('tenants')->whereIn('property_id', $inPid)->get()->getResultArray()
        );
        $inTid = $tenantIds === [] ? [-1] : $tenantIds;

        // --------------------------------------------------------------
        // Keuangan bulan berjalan
        // --------------------------------------------------------------
        $income = (float) ($db->table('payments')->selectSum('amount')
            ->where('status', 'terverifikasi')
            ->where('paid_at >=', $monthStart)
            ->whereIn('tenant_id', $inTid)
            ->get()->getRow()->amount ?? 0);
        if ($tenantIds === []) {
            $income = 0.0;
        }

        $expense = (float) ($db->table('expenses')->selectSum('amount')
            ->whereIn('property_id', $inPid)
            ->where('expense_date >=', $monthStart)
            ->get()->getRow()->amount ?? 0);

        $overdue = (float) ($db->table('invoices')->select('SUM(total - paid_amount) AS sisa')
            ->whereIn('property_id', $inPid)
            ->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->get()->getRow()->sisa ?? 0);

        // --------------------------------------------------------------
        // Operasional
        // --------------------------------------------------------------
        $pendingPayments = (int) $db->table('payments')
            ->where('status', 'menunggu')
            ->whereIn('tenant_id', $inTid)
            ->countAllResults();

        $newComplaints = (int) $db->table('complaints')
            ->whereIn('property_id', $inPid)
            ->where('status', 'baru')
            ->countAllResults();

        $emergencyComplaints = (int) $db->table('complaints')
            ->whereIn('property_id', $inPid)
            ->where('priority', 'darurat')
            ->whereIn('status', ['baru', 'diproses'])
            ->countAllResults();

        // --------------------------------------------------------------
        // Daftar: kontrak mau berakhir ≤ 30 hari
        // --------------------------------------------------------------
        $expiringContracts = $db->table('contracts')
            ->select('contracts.*, rooms.room_number, tenants.full_name')
            ->join('rooms', 'rooms.id = contracts.room_id')
            ->join('tenants', 'tenants.id = contracts.tenant_id')
            ->whereIn('contracts.property_id', $inPid)
            ->where('contracts.status', 'aktif')
            ->where('contracts.end_date >=', $today)
            ->where('contracts.end_date <=', date('Y-m-d', strtotime('+30 days')))
            ->orderBy('contracts.end_date', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        // Keluhan prioritas tinggi / darurat yang masih diproses
        $priorityComplaints = $db->table('complaints')
            ->select('complaints.*, rooms.room_number, tenants.full_name')
            ->join('rooms', 'rooms.id = complaints.room_id', 'left')
            ->join('tenants', 'tenants.id = complaints.tenant_id')
            ->whereIn('complaints.property_id', $inPid)
            ->whereIn('complaints.priority', ['tinggi', 'darurat'])
            ->whereIn('complaints.status', ['baru', 'diproses'])
            ->orderBy('FIELD(complaints.priority, "darurat", "tinggi")')
            ->limit(8)
            ->get()
            ->getResultArray();

        // Perawatan terdekat ≤ 14 hari (termasuk yang terlambat)
        $maintenance = $db->table('maintenance_records')
            ->whereIn('property_id', $inPid)
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->where('scheduled_date <=', date('Y-m-d', strtotime('+14 days')))
            ->orderBy('scheduled_date', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        // Aktivitas terbaru yang terikat properti ini (baris tanpa properti
        // bersifat global/umum — login & pengaturan — ikut ditampilkan)
        $logs = $db->table('activity_logs')
            ->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->groupStart()
                ->whereIn('activity_logs.property_id', $inPid)
                ->orWhere('activity_logs.property_id', null)
            ->groupEnd()
            ->orderBy('activity_logs.created_at', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();

        return view('manager/dashboard', [
            'title'                => 'Dashboard Pengelola',
            'property'             => $property,
            'propertyId'           => $pid,
            'activeRooms'          => $activeRooms,
            'filledRooms'          => $filledRooms,
            'occupancy'            => $occupancy,
            'income'               => $income,
            'expense'              => $expense,
            'profit'               => $income - $expense,
            'overdue'              => $overdue,
            'pendingPayments'      => $pendingPayments,
            'newComplaints'        => $newComplaints,
            'emergencyComplaints'  => $emergencyComplaints,
            'expiringContracts'    => $expiringContracts,
            'priorityComplaints'   => $priorityComplaints,
            'maintenance'          => $maintenance,
            'logs'                 => $logs,
        ]);
    }

    /**
     * Properti aktif sesi; bila kosong, properti pertama milik pengguna.
     */
    private function activePropertyId(): ?int
    {
        $pid = $this->propertyId();
        if ($pid !== null) {
            return $pid;
        }

        $ids = $this->accessiblePropertyIds();

        return $ids !== null && $ids !== [] ? (int) $ids[0] : null;
    }
}
