<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Services\BillingService;
use App\Services\PaymentService;

/**
 * Tagihan: daftar, detail, buat manual, terbitkan, batalkan, form pembayaran,
 * PDF tagihan, dan pemicu billing otomatis.
 */
class Invoice extends BaseController
{
    public function index()
    {
        return view('manager/invoices/index', ['title' => 'Tagihan']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('invoices i')
            ->select('i.*, c.contract_number, c.rent_amount, r.room_number, t.full_name AS tenant_name')
            ->join('contracts c', 'c.id = i.contract_id', 'left')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('tenants t', 't.id = i.tenant_id', 'left')
            ->where('i.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $items = $this->db->table('invoice_items')
            ->where('invoice_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $payments = $this->db->table('payments p')
            ->select('p.*, u.name AS verifier_name')
            ->join('users u', 'u.id = p.verified_by', 'left')
            ->where('p.invoice_id', $id)
            ->orderBy('p.paid_at', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/invoices/show', [
            'title'  => 'Tagihan ' . esc($row['invoice_number']),
            'row'    => $row,
            'items'  => $items,
            'payments' => $payments,
        ]);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/invoices/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] !== 'draft') {
            return $this->error('Hanya tagihan draft yang dapat diubah.');
        }

        $errors = [];
        $dueDate = $this->request->getPost('due_date');
        if ($dueDate === '') {
            $errors['due_date'] = 'Tanggal jatuh tempo wajib diisi.';
        }
        $discount = (float) ($this->request->getPost('discount') ?? 0);
        $lateFee  = (float) ($this->request->getPost('late_fee') ?? 0);
        if ($discount < 0 || $lateFee < 0) {
            $errors['amount'] = 'Diskon dan denda tidak boleh negatif.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $old = ['discount' => $row['discount'], 'late_fee' => $row['late_fee'], 'due_date' => $row['due_date']];
        $new = ['discount' => $discount, 'late_fee' => $lateFee, 'due_date' => $dueDate];

        // Hitung ulang total dari item
        $subtotal = 0;
        foreach ($this->db->table('invoice_items')->where('invoice_id', $id)->get()->getResultArray() as $it) {
            $subtotal += (float) $it['amount'];
        }
        $total = max(0, $subtotal - $discount + $lateFee);

        $this->db->table('invoices')->where('id', $id)->update([
            'discount'   => $discount,
            'late_fee'   => $lateFee,
            'due_date'   => $dueDate,
            'total'      => $total,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('tagihan', 'diubah', $id, $old, $new, (int) $row['property_id']);

        return $this->success('Tagihan diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] === 'lunas') {
            return $this->error('Tagihan lunas tidak dapat dihapus.');
        }

        $this->db->transBegin();
        try {
            $this->db->table('invoice_items')->where('invoice_id', $id)->delete();
            $this->db->table('invoices')->where('id', $id)->delete();
            $this->db->transCommit();

            $this->logActivity('tagihan', 'dihapus', $id, $row, null, (int) $row['property_id']);

            return $this->success('Tagihan dihapus.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menghapus tagihan: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // Tagihan manual multi-item
    // ------------------------------------------------------------------

    public function store()
    {
        $propertyId = $this->propertyId();
        $contractId = (int) $this->request->getPost('contract_id');
        $tenantId   = (int) $this->request->getPost('tenant_id');

        // Validasi scope properti pada kontrak (IDOR-safe)
        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        $accessible = $this->accessiblePropertyIds();
        if (! $contract) {
            return $this->error('Kontrak tidak ditemukan.', null, 404);
        }
        if ($accessible !== null && ! in_array((int) $contract['property_id'], $accessible, true)) {
            return $this->error('Kontrak milik properti lain.', null, 403);
        }

        $periodMonth = (int) $this->request->getPost('period_month');
        $periodYear  = (int) $this->request->getPost('period_year');
        $issueDate   = $this->request->getPost('issue_date') ?: date('Y-m-d');
        $dueDate     = $this->request->getPost('due_date');
        $status      = (string) $this->request->getPost('status');
        $discount    = (float) ($this->request->getPost('discount') ?? 0);
        $lateFee     = (float) ($this->request->getPost('late_fee') ?? 0);

        if ($periodMonth < 1 || $periodMonth > 12 || $periodYear < 2000) {
            return $this->validationError(['period_month' => 'Bulan/tahun tidak valid.']);
        }
        if ($dueDate === '') {
            return $this->validationError(['due_date' => 'Tanggal jatuh tempo wajib diisi.']);
        }
        if (! in_array($status, ['draft', 'terbit'], true)) {
            $status = 'draft';
        }

        // Kumpulkan item
        $itemTypes  = $this->request->getPost('item_type') ?? [];
        $itemDescs  = $this->request->getPost('description') ?? [];
        $itemQtys   = $this->request->getPost('qty') ?? [];
        $itemPrices = $this->request->getPost('unit_price') ?? [];

        $items = [];
        $subtotal = 0;
        foreach ($itemTypes as $i => $type) {
            $desc = trim((string) ($itemDescs[$i] ?? ''));
            $qty  = max(0, (float) ($itemQtys[$i] ?? 1));
            $prc  = max(0, (float) ($itemPrices[$i] ?? 0));
            if ($desc === '' && $qty === 0) continue;
            $items[] = [
                'item_type'   => in_array($type, ['sewa', 'listrik', 'air', 'denda', 'lainnya'], true) ? $type : 'lainnya',
                'description' => $desc !== '' ? $desc : 'Item',
                'qty'         => $qty,
                'unit_price'  => $prc,
                'amount'      => $qty * $prc,
            ];
            $subtotal += $qty * $prc;
        }

        if ($items === []) {
            return $this->validationError(['items' => 'Minimal satu item tagihan.']);
        }

        $total = max(0, $subtotal - $discount + $lateFee);
        $tenantId = $tenantId ?: (int) ($contract['tenant_id'] ?? 0);

        [$invoiceId, $error] = (new BillingService($this->db))->createManual([
            'property_id'  => $propertyId,
            'contract_id'  => $contractId,
            'tenant_id'    => $tenantId,
            'period_month' => $periodMonth,
            'period_year'  => $periodYear,
            'issue_date'   => $issueDate,
            'due_date'     => $dueDate,
            'discount'     => $discount,
            'late_fee'     => $lateFee,
            'status'       => $status,
        ], $items);

        if ($invoiceId === 0) {
            return $this->error($error ?? 'Gagal membuat tagihan.');
        }

        $this->logActivity('tagihan', 'buat_manual', $invoiceId, null, [
            'contract_id' => $contractId, 'total' => $total, 'status' => $status,
        ], $propertyId);

        return $this->success('Tagihan manual berhasil dibuat.', ['id' => $invoiceId, 'redirect' => '/manager/invoices/' . $invoiceId]);
    }

    // ------------------------------------------------------------------
    // Publish / cancel / generate otomatis
    // ------------------------------------------------------------------

    public function publish(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] !== 'draft') {
            return $this->error('Hanya tagihan draft yang dapat diterbitkan.');
        }

        $this->db->table('invoices')->where('id', $id)->update([
            'status'     => 'terbit',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('tagihan', 'terbitkan', $id, ['status' => 'draft'], ['status' => 'terbit'],
            (int) $row['property_id']);

        return $this->success('Tagihan diterbitkan.');
    }

    public function cancel(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] === 'lunas' || $row['status'] === 'batal') {
            return $this->error('Tagihan lunas atau batal tidak dapat dibatalkan.');
        }

        $this->db->table('invoices')->where('id', $id)->update([
            'status'     => 'batal',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('tagihan', 'batalkan', $id, ['status' => $row['status']], ['status' => 'batal'],
            (int) $row['property_id']);

        return $this->success('Tagihan dibatalkan.');
    }

    public function generate()
    {
        // Panggil billing untuk tanggal hari ini
        $date = $this->request->getPost('date') ?: date('Y-m-d');
        $summary = (new BillingService($this->db))->generateForDate($date);

        $this->logActivity('tagihan', 'generate_otomatis', null, null, [
            'date' => $date, 'created' => $summary['created'], 'skipped' => $summary['skipped'], 'failed' => $summary['failed'],
        ], $this->propertyId());

        return $this->success('Penagihan selesai.', $summary);
    }

    // ------------------------------------------------------------------
    // Form pembayaran (modal)
    // ------------------------------------------------------------------

    public function payForm(int $id)
    {
        $row = $this->db->table('invoices')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] === 'lunas') {
            return $this->error('Tagihan sudah lunas.', null, 400);
        }

        $sisa = (float) $row['total'] - (float) $row['paid_amount'];

        return view('manager/invoices/pay_form', [
            'row'   => $row,
            'sisa'  => $sisa,
        ]);
    }

    // ------------------------------------------------------------------
    // PDF tagihan
    // ------------------------------------------------------------------

    public function pdf(int $id)
    {
        $row = $this->db->table('invoices i')
            ->select('i.*, c.contract_number, c.rent_amount, r.room_number, t.full_name AS tenant_name,
                t.phone AS tenant_phone, t.nik')
            ->join('contracts c', 'c.id = i.contract_id', 'left')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('tenants t', 't.id = i.tenant_id', 'left')
            ->where('i.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Tagihan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $items = $this->db->table('invoice_items')
            ->where('invoice_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $property = $this->db->table('properties')->where('id', (int) $row['property_id'])->get()->getRowArray();

        $filename = 'Tagihan-' . str_replace('/', '-', (string) $row['invoice_number']);

        (new \App\Libraries\PdfExporter())->download('pdf/invoice', [
            'invoice' => $row,
            'items'   => $items,
            'property'=> $property,
        ], $filename);
    }
}
