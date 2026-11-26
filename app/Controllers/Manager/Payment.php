<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;
use App\Libraries\PdfExporter;
use App\Services\BillingService;
use App\Services\PaymentService;

/**
 * Pembayaran: antrean verifikasi (terima/tolak), pembatalan,
 * ubah/hapus pembayaran menunggu, dan kuitansi PDF.
 *
 * Cakupan properti lewat join ke invoices (payments tidak punya property_id).
 */
class Payment extends BaseController
{
    private const METHODS = ['tunai', 'transfer', 'ewallet', 'lainnya'];

    public function index()
    {
        return view('manager/payments/index', ['title' => 'Pembayaran']);
    }

    /** Form penerimaan pembayaran berada di halaman tagihan (modal .js-pay). */
    public function create()
    {
        return redirect()->to(site_url('manager/payments'));
    }

    // ------------------------------------------------------------------
    // Simpan pembayaran (dipanggil dari modal tagihan)
    // ------------------------------------------------------------------

    public function store()
    {
        $invoiceId = (int) $this->request->getPost('invoice_id');
        $invoice   = $invoiceId > 0
            ? $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray()
            : null;

        if (! $invoice) {
            return $this->error('Tagihan tidak ditemukan.', null, 404);
        }
        if (! $this->assertProperty($invoice)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $errors = [];
        $amount = (float) $this->request->getPost('amount');
        if ($amount <= 0) {
            $errors['amount'] = 'Nominal pembayaran harus lebih dari nol.';
        }

        $method = (string) $this->request->getPost('method');
        if (! in_array($method, self::METHODS, true)) {
            $errors['method'] = 'Metode pembayaran tidak valid.';
        }

        $paidAt = $this->datetime($this->request->getPost('paid_at'));
        if ($paidAt === null) {
            $errors['paid_at'] = 'Tanggal pembayaran wajib diisi.';
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        // Bukti: berkas unggahan ATAU nama berkas yang sudah tersimpan.
        $proof = trim((string) $this->request->getPost('proof_file'));
        if ($proof === '' && isset($_FILES['proof_file'])) {
            [$name, $upErr] = (new FileUploader())->upload($_FILES['proof_file'], 'payments', 'receipt');
            if ($upErr !== null) {
                return $this->validationError(['proof_file' => $upErr]);
            }
            $proof = (string) $name;
        }

        [$paymentId, $error] = $this->service()->create([
            'invoice_id'  => $invoiceId,
            'amount'      => $amount,
            'method'      => $method,
            'paid_at'     => $paidAt,
            'proof_file'  => $proof !== '' ? $proof : null,
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            'by_manager'  => true, // tunai yang diinput pengelola langsung terverifikasi
            'verified_by' => $this->userId(),
        ]);

        if ($paymentId === 0) {
            return $this->error($error ?? 'Gagal menyimpan pembayaran.');
        }

        $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();

        $this->logActivity('pembayaran', 'dibuat', $paymentId, null, [
            'invoice_id' => $invoiceId,
            'amount'     => $amount,
            'method'     => $method,
            'status'     => $payment['status'] ?? null,
        ], (int) $invoice['property_id']);

        return $this->success('Pembayaran berhasil disimpan.', [
            'id'     => $paymentId,
            'status' => $payment['status'] ?? null,
        ]);
    }

    // ------------------------------------------------------------------
    // Detail
    // ------------------------------------------------------------------

    public function show(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }

        $property = $this->db->table('properties')->where('id', (int) $row['property_id'])->get()->getRowArray();
        $verifier = null;
        if (! empty($row['verified_by'])) {
            $verifier = $this->db->table('users')->where('id', (int) $row['verified_by'])->get()->getRowArray();
        }
        $proofUrl = ! empty($row['proof_file']) ? site_url('files/payments/' . $row['proof_file']) : null;

        return view('manager/payments/show', [
            'title'    => 'Detail Pembayaran',
            'row'      => $row,
            'property' => $property,
            'verifier' => $verifier,
            'proofUrl' => $proofUrl,
        ]);
    }

    // ------------------------------------------------------------------
    // Ubah / hapus (hanya pembayaran menunggu)
    // ------------------------------------------------------------------

    public function edit(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat diubah.');
        }

        return view('manager/payments/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat diubah.');
        }

        $errors  = [];
        $amount  = (float) $this->request->getPost('amount');
        $method  = (string) $this->request->getPost('method');
        $paidAt  = $this->datetime($this->request->getPost('paid_at'));
        $notes   = trim((string) $this->request->getPost('notes'));

        if ($amount <= 0) {
            $errors['amount'] = 'Nominal pembayaran harus lebih dari nol.';
        } else {
            $sisa = (float) $row['invoice_total'] - (float) $row['paid_amount'];
            if ($amount > $sisa + 0.001) {
                $errors['amount'] = 'Nominal melebihi sisa tagihan (' . rupiah($sisa) . ').';
            }
        }
        if (! in_array($method, self::METHODS, true)) {
            $errors['method'] = 'Metode pembayaran tidak valid.';
        }
        if ($paidAt === null) {
            $errors['paid_at'] = 'Tanggal pembayaran wajib diisi.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->table('payments')->where('id', $id)->update([
            'amount'     => $amount,
            'method'     => $method,
            'paid_at'    => $paidAt,
            'notes'      => $notes !== '' ? $notes : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('pembayaran', 'diubah', $id, [
            'amount' => (float) $row['amount'],
            'method' => $row['method'],
            'paid_at'=> $row['paid_at'],
        ], [
            'amount'  => $amount,
            'method'  => $method,
            'paid_at' => $paidAt,
        ], (int) $row['property_id']);

        return $this->success('Pembayaran diperbarui.');
    }

    public function delete(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat dihapus.');
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            $reason = 'Dibatalkan oleh pengelola.';
        }

        [$ok, $msg] = $this->service()->reject($id, (int) $this->userId(), $reason);
        if (! $ok) {
            return $this->error($msg);
        }

        $this->logActivity('pembayaran', 'dihapus', $id, ['status' => 'menunggu'], [
            'status' => 'ditolak',
            'reason' => $reason,
        ], (int) $row['property_id']);

        return $this->success('Pembayaran dihapus dan dibatalkan.');
    }

    // ------------------------------------------------------------------
    // Verifikasi / penolakan / pembatalan
    // ------------------------------------------------------------------

    public function verify(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat diverifikasi.');
        }

        [$ok, $msg] = $this->service()->verify($id, (int) $this->userId());
        if (! $ok) {
            return $this->error($msg);
        }

        $this->logActivity('pembayaran', 'diverifikasi', $id, ['status' => 'menunggu'],
            ['status' => 'terverifikasi'], (int) $row['property_id']);

        return $this->success($msg, ['status' => 'terverifikasi']);
    }

    public function rejectForm(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat ditolak.');
        }

        return view('manager/payments/reject_form', ['row' => $row]);
    }

    public function reject(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'menunggu') {
            return $this->error('Hanya pembayaran berstatus menunggu yang dapat ditolak.');
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return $this->validationError(['reason' => 'Alasan penolakan wajib diisi.']);
        }

        [$ok, $msg] = $this->service()->reject($id, (int) $this->userId(), $reason);
        if (! $ok) {
            return $this->error($msg);
        }

        $this->logActivity('pembayaran', 'ditolak', $id, ['status' => 'menunggu'], [
            'status' => 'ditolak',
            'reason' => $reason,
        ], (int) $row['property_id']);

        return $this->success($msg, ['status' => 'ditolak']);
    }

    public function cancel(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return $this->validationError(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        [$ok, $msg] = $this->service()->cancel($id, $reason, (int) $this->userId());
        if (! $ok) {
            return $this->error($msg);
        }

        $this->logActivity('pembayaran', 'dibatalkan', $id, ['status' => $row['status']], [
            'status' => 'ditolak',
            'reason' => $reason,
        ], (int) $row['property_id']);

        return $this->success($msg, ['status' => 'ditolak']);
    }

    // ------------------------------------------------------------------
    // Kuitansi PDF (hanya setelah terverifikasi)
    // ------------------------------------------------------------------

    public function receipt(int $id)
    {
        [$row, $error] = $this->find($id);
        if ($error !== null) {
            return $error;
        }
        if ($row['status'] !== 'terverifikasi') {
            return $this->error('Hanya pembayaran terverifikasi yang dapat dicetak kuitansinya.');
        }

        $property = $this->db->table('properties')->where('id', (int) $row['property_id'])->get()->getRowArray();
        $verifier = null;
        if (! empty($row['verified_by'])) {
            $verifier = $this->db->table('users')->where('id', (int) $row['verified_by'])->get()->getRowArray();
        }

        $filename = 'Kuitansi-' . str_replace('/', '-', (string) $row['payment_number']);

        (new PdfExporter())->download('pdf/receipt', [
            'payment'  => $row,
            'property' => $property,
            'verifier' => $verifier,
        ], $filename);
    }

    // ------------------------------------------------------------------
    // Bantuan
    // ------------------------------------------------------------------

    /** Muat pembayaran + tagihan + penghuni; [row, null] atau [null, respons galat]. */
    private function find(int $id): array
    {
        $row = $this->db->table('payments p')
            ->select('p.*, i.invoice_number, i.property_id, i.total AS invoice_total,
                i.paid_amount, i.status AS invoice_status, i.contract_id,
                t.full_name AS tenant_name, t.user_id AS tenant_user_id')
            ->join('invoices i', 'i.id = p.invoice_id')
            ->join('tenants t', 't.id = p.tenant_id', 'left')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if (! $row) {
            return [null, $this->error('Pembayaran tidak ditemukan.', null, 404)];
        }
        if (! $this->assertProperty($row)) {
            return [null, $this->error('Akses ditolak.', null, 403)];
        }

        return [$row, null];
    }

    private function service(): PaymentService
    {
        return new PaymentService($this->db, new BillingService($this->db));
    }

    private function datetime($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime(str_replace('T', ' ', $value));

        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }
}
