<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Pembayaran & verifikasi. Semua operasi menyentuh beberapa tabel
 * dan dibungkus transaksi.
 */
class PaymentService
{
    public function __construct(private BaseConnection $db, private BillingService $billing)
    {
    }

    /**
     * Catat pembayaran.
     *
     * @param array $data invoice_id, tenant_id, amount, method, paid_at, proof_file, notes, status
     * @return array{0:int,1:?string} [payment_id, galat]
     */
    public function create(array $data): array
    {
        $invoice = $this->db->table('invoices')->where('id', (int) $data['invoice_id'])->get()->getRowArray();
        if (! $invoice) {
            return [0, 'Tagihan tidak ditemukan.'];
        }
        if ($invoice['status'] === 'batal') {
            return [0, 'Tagihan sudah dibatalkan.'];
        }
        if ($invoice['status'] === 'lunas') {
            return [0, 'Tagihan sudah lunas.'];
        }

        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            return [0, 'Nominal pembayaran harus lebih dari nol.'];
        }

        $sisa = (float) $invoice['total'] - (float) $invoice['paid_amount'];
        if ($amount > $sisa + 0.001) {
            return [0, 'Nominal melebihi sisa tagihan (' . rupiah($sisa) . ').'];
        }

        // Tunai yang diinput pengelola langsung terverifikasi.
        $status = (($data['method'] ?? 'transfer') === 'tunai' && ! empty($data['by_manager']))
            ? 'terverifikasi'
            : 'menunggu';

        $this->db->transBegin();

        try {
            $this->db->table('payments')->insert([
                'payment_number' => berikutnya_nomor('payments', 'payment_number', 'BYR'),
                'invoice_id'     => (int) $invoice['id'],
                'tenant_id'      => (int) $invoice['tenant_id'],
                'amount'         => $amount,
                'method'         => (string) ($data['method'] ?? 'transfer'),
                'paid_at'        => $data['paid_at'] ?? date('Y-m-d H:i:s'),
                'proof_file'     => $data['proof_file'] ?? null,
                'status'         => $status,
                'verified_by'    => $status === 'terverifikasi' ? ($data['verified_by'] ?? null) : null,
                'verified_at'    => $status === 'terverifikasi' ? date('Y-m-d H:i:s') : null,
                'notes'          => $data['notes'] ?? null,
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $paymentId = (int) $this->db->insertID();

            if ($status === 'terverifikasi') {
                $this->applyToInvoice((int) $invoice['id'], $amount);
            }

            $this->db->transCommit();

            return [$paymentId, null];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [0, 'Gagal menyimpan pembayaran: ' . $e->getMessage()];
        }
    }

    /**
     * Verifikasi pembayaran → tambahkan ke paid_amount, perbarui status invoice,
     * kirim notifikasi ke penghuni.
     *
     * @return array{0:bool,1:string} [sukses, pesan]
     */
    public function verify(int $paymentId, int $verifierId): array
    {
        $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
        if (! $payment) {
            return [false, 'Pembayaran tidak ditemukan.'];
        }
        if ($payment['status'] === 'terverifikasi') {
            return [false, 'Pembayaran sudah terverifikasi.'];
        }
        if ($payment['status'] === 'ditolak') {
            return [false, 'Pembayaran sudah ditolak.'];
        }

        $this->db->transBegin();

        try {
            $this->db->table('payments')->where('id', $paymentId)->update([
                'status'      => 'terverifikasi',
                'verified_by' => $verifierId,
                'verified_at' => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            $newStatus = $this->applyToInvoice((int) $payment['invoice_id'], (float) $payment['amount']);

            // Notifikasi penghuni
            if ($payment['tenant_id']) {
                $tenant = $this->db->table('tenants')->where('id', (int) $payment['tenant_id'])->get()->getRow();
                $invoice = $this->db->table('invoices')->where('id', (int) $payment['invoice_id'])->get()->getRow();

                if ($tenant && $tenant->user_id) {
                    $this->db->table('notifications')->insert([
                        'user_id'    => (int) $tenant->user_id,
                        'title'      => 'Pembayaran diterima',
                        'message'    => 'Pembayaran ' . $payment['payment_number'] . ' sebesar ' . rupiah($payment['amount'])
                            . ' telah diverifikasi. Status tagihan ' . ($invoice->invoice_number ?? '') . ': ' . $newStatus . '.',
                        'link'       => '/tenant/invoices/' . ($invoice->id ?? ''),
                        'is_read'    => 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $this->db->transCommit();

            return [true, 'Pembayaran berhasil diverifikasi. Status tagihan: ' . $newStatus];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [false, 'Gagal memverifikasi: ' . $e->getMessage()];
        }
    }

    /** Tolak pembayaran beserta alasan (dikirim sebagai notifikasi). */
    public function reject(int $paymentId, int $verifierId, string $reason): array
    {
        $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
        if (! $payment) {
            return [false, 'Pembayaran tidak ditemukan.'];
        }
        if ($payment['status'] !== 'menunggu') {
            return [false, 'Hanya pembayaran berstatus menunggu yang dapat ditolak.'];
        }

        $this->db->transBegin();

        try {
            $this->db->table('payments')->where('id', $paymentId)->update([
                'status'     => 'ditolak',
                'notes'      => trim(($payment['notes'] ? $payment['notes'] . "\n" : '') . 'Ditolak: ' . $reason),
                'verified_by'=> $verifierId,
                'verified_at'=> date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $tenant = $this->db->table('tenants')->where('id', (int) $payment['tenant_id'])->get()->getRow();
            if ($tenant && $tenant->user_id) {
                $this->db->table('notifications')->insert([
                    'user_id'    => (int) $tenant->user_id,
                    'title'      => 'Pembayaran ditolak',
                    'message'    => 'Pembayaran ' . $payment['payment_number'] . ' ditolak. Alasan: ' . $reason,
                    'link'       => '/tenant/payments',
                    'is_read'    => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $this->db->transCommit();

            return [true, 'Pembayaran ditolak dan penghuni diberi tahu.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [false, 'Gagal menolak: ' . $e->getMessage()];
        }
    }

    /** Batalkan pembayaran terverifikasi (Admin/Pengelola, wajib alasan). */
    public function cancel(int $paymentId, string $reason, int $actorId): array
    {
        $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
        if (! $payment) {
            return [false, 'Pembayaran tidak ditemukan.'];
        }
        if ($payment['status'] !== 'terverifikasi') {
            return [false, 'Hanya pembayaran terverifikasi yang dapat dibatalkan.'];
        }
        if (trim($reason) === '') {
            return [false, 'Alasan pembatalan wajib diisi.'];
        }

        $this->db->transBegin();

        try {
            $this->db->table('payments')->where('id', $paymentId)->update([
                'status'     => 'ditolak',
                'notes'      => trim(($payment['notes'] ? $payment['notes'] . "\n" : '') . 'Dibatalkan: ' . $reason),
                'verified_by'=> $actorId,
                'verified_at'=> date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // Kurangi paid_amount invoice
            $invoice = $this->db->table('invoices')->where('id', (int) $payment['invoice_id'])->get()->getRowArray();
            $newPaid = max(0, (float) $invoice['paid_amount'] - (float) $payment['amount']);
            $this->db->table('invoices')->where('id', (int) $invoice['id'])->update([
                'paid_amount' => $newPaid,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            $newStatus = $this->billing->refreshStatus((int) $invoice['id']);

            $this->db->transCommit();

            return [true, 'Pembayaran dibatalkan. Status tagihan: ' . $newStatus];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [false, 'Gagal membatalkan: ' . $e->getMessage()];
        }
    }

    /**
     * Tambahkan nominal pembayaran ke invoice dan perbarui statusnya.
     * Asumsi sudah dalam transaksi.
     */
    private function applyToInvoice(int $invoiceId, float $amount): string
    {
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        $newPaid = (float) $invoice['paid_amount'] + $amount;

        $this->db->table('invoices')->where('id', $invoiceId)->update([
            'paid_amount' => $newPaid,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return $this->billing->refreshStatus($invoiceId);
    }
}
