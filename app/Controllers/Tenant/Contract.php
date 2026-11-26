<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Libraries\PdfExporter;

/**
 * Kontrak & deposit milik penghuni (hanya miliknya sendiri).
 */
class Contract extends BaseController
{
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
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $contracts = $this->db->table('contracts c')
            ->select('c.*, r.room_number, rt.name AS room_type_name')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('room_types rt', 'rt.id = r.room_type_id', 'left')
            ->where('c.tenant_id', (int) $tenant['id'])
            ->where('c.deleted_at', null)
            ->orderBy('c.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $deposits = [];
        foreach ($contracts as $c) {
            $d = $this->db->table('deposits')->where('contract_id', (int) $c['id'])->get()->getRowArray();
            $deposits[(int) $c['id']] = $d;
        }

        return view('tenant/contracts/index', [
            'title'    => 'Kontrak & Deposit',
            'tenant'   => $tenant,
            'contracts'=> $contracts,
            'deposits' => $deposits,
        ]);
    }

    public function pdf(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $contract = $this->db->table('contracts c')
            ->select('c.*, r.room_number, rt.name AS room_type_name')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('room_types rt', 'rt.id = r.room_type_id', 'left')
            ->where('c.id', $id)
            ->where('c.tenant_id', (int) $tenant['id'])
            ->get()
            ->getRowArray();

        if (! $contract) {
            return $this->error('Kontrak tidak ditemukan atau akses ditolak.', null, 404);
        }

        $deposit = $this->db->table('deposits')->where('contract_id', $id)->get()->getRowArray();
        $property = $this->db->table('properties')->where('id', (int) $contract['property_id'])->get()->getRowArray();

        $pdf = new PdfExporter();
        $pdf->download('pdf/contract', [
            'title'   => 'Kontrak ' . esc($contract['contract_number']),
            'contract'=> $contract,
            'deposit' => $deposit,
            'property'=> $property,
            'tenant'  => $tenant,
        ], 'kontrak_' . str_replace('/', '-', $contract['contract_number']));
    }
}
