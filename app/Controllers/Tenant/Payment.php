<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;
use App\Libraries\PdfExporter;
use App\Services\BillingService;
use App\Services\PaymentService;

/**
 * Pembayaran penghuni: ajukan pembayaran (POST), riwayat, kuitansi PDF.
 */
class Payment extends BaseController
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

    /**
     * POST /tenant/payments — ajukan pembayaran dari halaman detail tagihan.
     */
    public function create()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $invoiceId = (int) $this->request->getPost('invoice_id');
        $amountRaw = str_replace(',', '.', trim((string) $this->request->getPost('amount')));
        $method    = (string) $this->request->getPost('method');
        $paidAt    = trim((string) $this->request->getPost('paid_at'));
        $notes     = trim((string) $this->request->getPost('notes'));

        $errors = [];

        if ($invoiceId <= 0) {
            $errors['invoice_id'] = 'Tagihan wajib dipilih.';
        }

        if ($amountRaw === '' || ! is_numeric($amountRaw)) {
            $errors['amount'] = 'Nominal pembayaran wajib diisi angka.';
        }

        if (! in_array($method, ['tunai', 'transfer', 'ewallet', 'lainnya'], true)) {
            $errors['method'] = 'Metode pembayaran tidak valid.';
        }

        $invoice = null;
        if ($invoiceId > 0) {
            $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
            if (! $invoice) {
                return $this->error('Tagihan tidak ditemukan.', null, 404);
            }
            if ((int) $invoice['tenant_id'] !== (int) $tenant['id']) {
                return $this->error('Akses ditolak.', null, 403);
            }
            if (in_array($invoice['status'], ['lunas', 'batal'], true)) {
                $errors['amount'] = $invoice['status'] === 'lunas'
                    ? 'Tagihan sudah lunas.'
                    : 'Tagihan sudah dibatalkan.';
            }
        }

        $amount = (float) $amountRaw;
        if (! isset($errors['amount']) && $invoice) {
            $sisa = (float) $invoice['total'] - (float) $invoice['paid_amount'];
            if ($amount <= 0) {
                $errors['amount'] = 'Nominal pembayaran harus lebih dari nol.';
            } elseif ($amount > $sisa + 0.001) {
                $errors['amount'] = 'Nominal melebihi sisa tagihan (' . rupiah($sisa) . ').';
            }
        }

        // Waktu bayar: default sekarang, format input datetime-local "YYYY-MM-DDTHH:mm".
        if ($paidAt === '') {
            $paidAtSql = date('Y-m-d H:i:s');
        } else {
            $ts = strtotime(str_replace('T', ' ', $paidAt));
            if ($ts === false) {
                $errors['paid_at'] = 'Waktu pembayaran tidak valid.';
            }
            $paidAtSql = date('Y-m-d H:i:s', $ts);
        }

        // Unggah bukti (opsional).
        $proofFile = null;
        $file      = $_FILES['proof_file'] ?? null;
        if ($file !== null && is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$proofFile, $fileError] = (new FileUploader())->upload($file, 'payments', 'receipt');
            if ($fileError !== null) {
                $errors['proof_file'] = $fileError;
            }
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $service = new PaymentService($this->db, new BillingService($this->db));
        [$paymentId, $err] = $service->create([
            'invoice_id' => $invoiceId,
            'tenant_id'  => (int) $tenant['id'],
            'amount'     => $amount,
            'method'     => $method,
            'paid_at'    => $paidAtSql,
            'proof_file' => $proofFile,
            'notes'      => $notes !== '' ? $notes : null,
        ]);

        if ($err !== null) {
            return $this->error($err, ['amount' => $err], 422);
        }

        $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();

        // Beri tahu pengelola properti bahwa ada pembayaran menunggu verifikasi.
        $this->notifyProperty(
            (int) $invoice['property_id'],
            'Pembayaran baru menunggu verifikasi',
            'Pembayaran ' . ($payment['payment_number'] ?? '') . ' sebesar ' . rupiah($amount)
                . ' dari ' . $tenant['full_name'] . ' untuk tagihan ' . $invoice['invoice_number'] . '.',
            '/manager/payments'
        );

        $this->logActivity(
            'pembayaran',
            'diajukan',
            $paymentId,
            null,
            ['invoice_id' => $invoiceId, 'amount' => $amount, 'method' => $method],
            (int) $invoice['property_id']
        );

        return $this->success('Pembayaran berhasil dikirim dan menunggu verifikasi pengelola.', [
            'redirect' => '/tenant/payments',
        ]);
    }

    /** GET /tenant/payments — riwayat pembayaran milik penghuni. */
    public function index()
    {
        $tenant = $this->tenant();

        $payments = [];
        $totalTerverifikasi = 0.0;
        $menungguCount = 0;

        if ($tenant !== []) {
            $payments = $this->db->table('payments p')
                ->select('p.*, i.invoice_number, i.status AS invoice_status')
                ->join('invoices i', 'i.id = p.invoice_id', 'left')
                ->where('p.tenant_id', (int) $tenant['id'])
                ->orderBy('p.created_at', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($payments as $row) {
                if ($row['status'] === 'terverifikasi') {
                    $totalTerverifikasi += (float) $row['amount'];
                } elseif ($row['status'] === 'menunggu') {
                    $menungguCount++;
                }
            }
        }

        return view('tenant/payments/index', [
            'title'               => 'Pembayaran',
            'tenant'              => $tenant,
            'payments'            => $payments,
            'totalTerverifikasi'  => $totalTerverifikasi,
            'menungguCount'       => $menungguCount,
        ]);
    }

    /** GET /tenant/payments/(:num)/receipt — kuitansi PDF (hanya terverifikasi). */
    public function receipt(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $payment = $this->db->table('payments')->where('id', $id)->get()->getRowArray();
        if (! $payment) {
            return $this->error('Pembayaran tidak ditemukan.', null, 404);
        }
        if ((int) $payment['tenant_id'] !== (int) $tenant['id']) {
            return $this->error('Akses ditolak.', null, 403);
        }
        if ($payment['status'] !== 'terverifikasi') {
            return $this->error('Kuitansi hanya tersedia untuk pembayaran yang sudah terverifikasi.', null, 422);
        }

        $invoice = $this->db->table('invoices')
            ->where('id', (int) $payment['invoice_id'])
            ->get()
            ->getRowArray();

        $property = $invoice
            ? $this->db->table('properties')->where('id', (int) $invoice['property_id'])->get()->getRowArray()
            : null;

        $verifier = $payment['verified_by']
            ? $this->db->table('users')->where('id', (int) $payment['verified_by'])->get()->getRowArray()
            : null;

        $contract = $invoice
            ? $this->db->table('contracts')->where('id', (int) $invoice['contract_id'])->get()->getRowArray()
            : null;

        $room = $contract
            ? $this->db->table('rooms')->where('id', (int) $contract['room_id'])->get()->getRowArray()
            : null;

        $pdf = new PdfExporter();
        $pdf->download('pdf/receipt', [
            'title'     => 'Kuitansi ' . $payment['payment_number'],
            'payment'   => $payment,
            'invoice'   => $invoice,
            'property'  => $property,
            'tenant'    => $tenant,
            'verifier'  => $verifier,
            'room'      => $room,
        ], 'kuitansi_' . str_replace('/', '-', $payment['payment_number']));
    }
}
