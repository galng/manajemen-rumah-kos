<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Libraries\PdfExporter;

/**
 * Tagihan penghuni: daftar (server-rendered + filter status), detail,
 * dan unduh PDF. Semua query dijaga `tenant_id` milik pengguna login.
 */
class Invoice extends BaseController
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
        $status = (string) $this->request->getGet('status');

        $statuses = ['draft', 'terbit', 'sebagian', 'lunas', 'jatuh_tempo', 'batal'];
        if (! in_array($status, $statuses, true)) {
            $status = '';
        }

        $invoices = [];
        $totalSisa = 0.0;
        $unpaidCount = 0;

        if ($tenant !== []) {
            $q = $this->db->table('invoices')->where('tenant_id', (int) $tenant['id']);
            if ($status !== '') {
                $q->where('status', $status);
            }
            $invoices = $q
                ->orderBy('period_year', 'DESC')
                ->orderBy('period_month', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($invoices as $row) {
                $sisa = (float) $row['total'] - (float) $row['paid_amount'];
                $totalSisa += max(0, $sisa);
                if (in_array($row['status'], ['terbit', 'sebagian', 'jatuh_tempo'], true)) {
                    $unpaidCount++;
                }
            }
        }

        return view('tenant/invoices/index', [
            'title'      => 'Tagihan',
            'tenant'     => $tenant,
            'invoices'   => $invoices,
            'status'     => $status,
            'statuses'   => $statuses,
            'totalSisa'  => $totalSisa,
            'unpaidCount'=> $unpaidCount,
        ]);
    }

    public function show(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $invoice = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $invoice) {
            return $this->error('Tagihan tidak ditemukan.', null, 404);
        }
        if ((int) $invoice['tenant_id'] !== (int) $tenant['id']) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $items = $this->db->table('invoice_items')
            ->where('invoice_id', (int) $invoice['id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $payments = $this->db->table('payments')
            ->where('invoice_id', (int) $invoice['id'])
            ->where('tenant_id', (int) $tenant['id'])
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $contract = $this->db->table('contracts')
            ->where('id', (int) $invoice['contract_id'])
            ->get()
            ->getRowArray();

        $room = $contract
            ? $this->db->table('rooms')->where('id', (int) $contract['room_id'])->get()->getRowArray()
            : null;

        $sisa   = (float) $invoice['total'] - (float) $invoice['paid_amount'];
        $canPay = in_array($invoice['status'], ['terbit', 'sebagian', 'jatuh_tempo'], true) && $sisa > 0.001;

        return view('tenant/invoices/show', [
            'title'    => 'Tagihan ' . $invoice['invoice_number'],
            'tenant'   => $tenant,
            'invoice'  => $invoice,
            'items'    => $items,
            'payments' => $payments,
            'contract' => $contract,
            'room'     => $room,
            'sisa'     => $sisa,
            'canPay'   => $canPay,
            'property' => $this->db->table('properties')->where('id', (int) $invoice['property_id'])->get()->getRowArray(),
        ]);
    }

    public function pdf(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $invoice = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $invoice) {
            return $this->error('Tagihan tidak ditemukan.', null, 404);
        }
        if ((int) $invoice['tenant_id'] !== (int) $tenant['id']) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $items = $this->db->table('invoice_items')
            ->where('invoice_id', (int) $invoice['id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $contract = $this->db->table('contracts')
            ->where('id', (int) $invoice['contract_id'])
            ->get()
            ->getRowArray();

        $room = $contract
            ? $this->db->table('rooms')->where('id', (int) $contract['room_id'])->get()->getRowArray()
            : null;

        $property = $this->db->table('properties')
            ->where('id', (int) $invoice['property_id'])
            ->get()
            ->getRowArray();

        $this->logActivity('tagihan', 'diunduh_pdf', (int) $invoice['id'], null, null, (int) $invoice['property_id']);

        $pdf = new PdfExporter();
        $pdf->download('pdf/invoice', [
            'title'    => 'Tagihan ' . $invoice['invoice_number'],
            'property' => $property,
            'invoice'  => $invoice,
            'items'    => $items,
            'tenant'   => $tenant,
            'contract' => $contract,
            'room'     => $room,
            'sisa'     => (float) $invoice['total'] - (float) $invoice['paid_amount'],
        ], 'tagihan_' . str_replace('/', '-', $invoice['invoice_number']));
    }
}
