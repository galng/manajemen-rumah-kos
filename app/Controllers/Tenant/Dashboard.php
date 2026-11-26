<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;

/**
 * Beranda portal penghuni: sapaan, kamar & kontrak, tagihan belum lunas,
 * aksi cepat, riwayat pembayaran, keluhan aktif, hitung mundur kontrak.
 */
class Dashboard extends BaseController
{
    /** Baris `tenants` milik pengguna login ([] bila akun belum terhubung). */
    protected function tenant(): array
    {
        $row = $this->db->table('tenants')
            ->where('user_id', (int) $this->userId())
            ->where('deleted_at', null)
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: [];
    }

    public function index()
    {
        $tenant = $this->tenant();

        $data = [
            'title'   => 'Beranda',
            'tenant'  => $tenant,
            'property' => null,
            'contract' => null,
            'room'     => null,
            'roomType' => null,
            'deposit'  => null,
            'unpaid'   => [],
            'totalSisa' => 0.0,
            'recentPayments' => [],
            'openComplaints' => [],
            'daysLeft'  => null,
            'activeComplaint' => null,
        ];

        if ($tenant === []) {
            return view('tenant/dashboard', $data);
        }

        $tenantId = (int) $tenant['id'];

        $data['property'] = $this->db->table('properties')
            ->where('id', (int) $tenant['property_id'])
            ->get()
            ->getRowArray();

        $contract = $this->db->table('contracts')
            ->where('tenant_id', $tenantId)
            ->where('status', 'aktif')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (! $contract) {
            $contract = $this->db->table('contracts')
                ->where('tenant_id', $tenantId)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
        }

        $data['contract'] = $contract;

        if ($contract) {
            $data['room'] = $this->db->table('rooms')
                ->where('id', (int) $contract['room_id'])
                ->get()
                ->getRowArray();

            if ($data['room']) {
                $data['roomType'] = $this->db->table('room_types')
                    ->where('id', (int) $data['room']['room_type_id'])
                    ->get()
                    ->getRowArray();
            }

            $data['deposit'] = $this->db->table('deposits')
                ->where('contract_id', (int) $contract['id'])
                ->get()
                ->getRowArray();

            $end = strtotime((string) $contract['end_date']);
            if ($end !== false) {
                $data['daysLeft'] = (int) floor(($end - strtotime(date('Y-m-d'))) / 86400);
            }
        }

        // Tagihan belum lunas (terbit / sebagian / jatuh_tempo)
        $unpaid = $this->db->table('invoices')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->orderBy('due_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $totalSisa = 0.0;
        foreach ($unpaid as $row) {
            $row['sisa'] = (float) $row['total'] - (float) $row['paid_amount'];
            $totalSisa  += $row['sisa'];
            $data['unpaid'][] = $row;
        }
        $data['totalSisa'] = $totalSisa;

        // Pembayaran terakhir
        $data['recentPayments'] = $this->db->table('payments p')
            ->select('p.*, i.invoice_number')
            ->join('invoices i', 'i.id = p.invoice_id', 'left')
            ->where('p.tenant_id', $tenantId)
            ->orderBy('p.created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Keluhan yang sedang berjalan
        $open = $this->db->table('complaints')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['baru', 'diproses'])
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $data['openComplaints'] = $open;
        $data['activeComplaint'] = $open[0] ?? null;

        return view('tenant/dashboard', $data);
    }
}
