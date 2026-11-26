<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Deposit: daftar, terima (ditahan), potongan, refund, dan berita acara PDF.
 * Semua operasi keuangan dibungkus transaksi.
 */
class Deposit extends BaseController
{
    public function index()
    {
        return view('manager/deposits/index', ['title' => 'Deposit']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('deposits d')
            ->select('d.*, c.contract_number, c.rent_amount, r.room_number, t.full_name AS tenant_name')
            ->join('contracts c', 'c.id = d.contract_id')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('tenants t', 't.id = c.tenant_id', 'left')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/deposits/show', [
            'title' => 'Deposit ' . esc($row['contract_number']),
            'row'   => $row,
        ]);
    }

    public function receive(int $id)
    {
        $row = $this->db->table('deposits d')
            ->join('contracts c', 'c.id = d.contract_id')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] !== 'belum_dibayar') {
            return $this->error('Hanya deposit belum dibayar yang dapat diterima.');
        }

        $receivedAt = $this->request->getPost('received_at') ?: date('Y-m-d');

        $this->db->transBegin();
        try {
            $this->db->table('deposits')->where('id', $id)->update([
                'status'       => 'ditahan',
                'received_at'  => $receivedAt,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

            $this->logActivity('deposit', 'terima', $id, ['status' => 'belum_dibayar'], ['status' => 'ditahan', 'received_at' => $receivedAt],
                (int) $row['property_id'] ?? null);

            $this->db->transCommit();

            return $this->success('Deposit diterima dan ditahan.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menerima deposit: ' . $e->getMessage());
        }
    }

    public function deductForm(int $id)
    {
        $row = $this->db->table('deposits d')
            ->join('contracts c', 'c.id = d.contract_id')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/deposits/deduct_form', [
            'row' => $row,
        ]);
    }

    public function deduct(int $id)
    {
        $row = $this->db->table('deposits')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }
        if (! in_array($row['status'], ['ditahan', 'dikembalikan_sebagian'], true)) {
            return $this->error('Hanya deposit ditahan yang dapat dipotong.');
        }

        $deduction  = (float) $this->request->getPost('deduction_amount');
        $reason     = trim((string) $this->request->getPost('deduction_reason'));

        if ($deduction < 0) {
            return $this->validationError(['deduction_amount' => 'Nominal potongan tidak boleh negatif.']);
        }
        if ($deduction > (float) $row['amount']) {
            return $this->validationError(['deduction_amount' => 'Potongan melebihi jumlah deposit.']);
        }
        if ($reason === '') {
            return $this->validationError(['deduction_reason' => 'Alasan potongan wajib diisi.']);
        }

        $oldDeduction = (float) $row['deduction_amount'];
        $newDeduction = $oldDeduction + $deduction;
        $refund       = max(0, (float) $row['amount'] - $newDeduction);
        $status       = $refund > 0 ? 'dikembalikan_sebagian' : 'disita';

        $this->db->transBegin();
        try {
            $this->db->table('deposits')->where('id', $id)->update([
                'deduction_amount' => $newDeduction,
                'deduction_reason' => trim((($row['deduction_reason'] ?? '') !== '' ? $row['deduction_reason'] . "\n" : '') . $reason),
                'refund_amount'    => $refund,
                'status'           => $status,
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

            $this->logActivity('deposit', 'potong', $id, [
                'deduction_amount' => $oldDeduction,
                'status'           => $row['status'],
            ], [
                'deduction_amount' => $newDeduction,
                'status'           => $status,
                'refund_amount'    => $refund,
            ], (int) $row['contract_id'] !== null ? $this->depositPropertyId($id) : null);

            $this->db->transCommit();

            return $this->success("Potongan sebesar " . rupiah($deduction) . " berhasil dicatat. Sisa refund: " . rupiah($refund) . ".");
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal mencatat potongan: ' . $e->getMessage());
        }
    }

    public function refundForm(int $id)
    {
        $row = $this->db->table('deposits d')
            ->join('contracts c', 'c.id = d.contract_id')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/deposits/refund_form', [
            'row' => $row,
        ]);
    }

    public function refund(int $id)
    {
        $row = $this->db->table('deposits')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }
        if (! in_array($row['status'], ['ditahan', 'dikembalikan_sebagian'], true)) {
            return $this->error('Hanya deposit ditahan yang dapat dikembalikan.');
        }

        $refundedAt = $this->request->getPost('refunded_at') ?: date('Y-m-d');

        $this->db->transBegin();
        try {
            $this->db->table('deposits')->where('id', $id)->update([
                'status'       => 'dikembalikan',
                'refunded_at'  => $refundedAt,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

            // Tutup kontrak & kembalikan kamar ke tersedia (check-out)
            $this->db->table('contracts')
                ->where('id', $row['contract_id'])
                ->update([
                    'status'          => 'berakhir',
                    'terminated_at'   => date('Y-m-d H:i:s'),
                    'termination_reason' => 'Check-out & refund deposit',
                    'updated_at'      => date('Y-m-d H:i:s'),
                ]);

            $contract = $this->db->table('contracts')->where('id', $row['contract_id'])->get()->getRowArray();
            if ($contract && ! empty($contract['room_id'])) {
                $this->db->table('rooms')->where('id', $contract['room_id'])->update([
                    'status' => 'tersedia',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $this->logActivity('deposit', 'refund', $id, ['status' => $row['status']], ['status' => 'dikembalikan', 'refunded_at' => $refundedAt],
                (int) $row['contract_id'] !== null ? $this->depositPropertyId($id) : null);

            $this->db->transCommit();

            return $this->success('Deposit dikembalikan sepenuhnya. Kontrak diakhiri, kamar kembali tersedia.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal mengembalikan deposit: ' . $e->getMessage());
        }
    }

    public function pdf(int $id)
    {
        $row = $this->db->table('deposits d')
            ->select('d.*, c.contract_number, c.rent_amount, c.deposit_amount, r.room_number, t.full_name AS tenant_name')
            ->join('contracts c', 'c.id = d.contract_id')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('tenants t', 't.id = c.tenant_id', 'left')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Deposit tidak ditemukan atau akses ditolak.', null, 404);
        }

        $property = $this->db->table('properties')->where('id', (int) $row['property_id'])->get()->getRowArray();

        $filename = 'Deposit-' . str_replace('/', '-', (string) $row['contract_number']);

        (new \App\Libraries\PdfExporter())->download('pdf/deposit', [
            'deposit' => $row,
            'property'=> $property,
        ], $filename);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function depositPropertyId(int $depositId): ?int
    {
        $row = $this->db->table('deposits d')
            ->join('contracts c', 'c.id = d.contract_id')
            ->where('d.id', $depositId)
            ->select('c.property_id')
            ->get()
            ->getRowArray();
        return $row ? (int) $row['property_id'] : null;
    }
}
