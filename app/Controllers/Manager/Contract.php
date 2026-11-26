<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\PdfExporter;
use App\Services\BillingService;
use App\Services\ContractService;

/**
 * Modul kontrak sewa (Admin & Pengelola).
 *
 * Alur: wizard 3 langkah → draft (+ deposit + tagihan pertama) → aktivasi →
 * perpanjangan / pindah kamar / pengakhiran / check-out.
 */
class Contract extends BaseController
{
    // ------------------------------------------------------------------
    // Halaman
    // ------------------------------------------------------------------

    public function index()
    {
        return view('manager/contracts/index', [
            'title' => 'Kontrak Sewa',
        ]);
    }

    /** Wizard 3 langkah: penghuni → kamar & periode → ringkasan biaya. */
    public function wizard()
    {
        $q   = $this->db->table('properties')->where('is_active', 1)->orderBy('name', 'ASC');
        $ids = $this->accessiblePropertyIds();

        if ($ids !== null) {
            $q->whereIn('id', $ids === [] ? [-1] : $ids);
        }

        return view('manager/contracts/wizard', [
            'title'           => 'Buat Kontrak',
            'properties'      => $q->get()->getResultArray(),
            'defaultProperty' => $this->propertyId(),
        ]);
    }

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    public function store()
    {
        $tenantId   = (int) $this->request->getPost('tenant_id');
        $roomId     = (int) $this->request->getPost('room_id');
        $startDate  = trim((string) $this->request->getPost('start_date'));
        $endDate    = trim((string) $this->request->getPost('end_date'));
        $type       = in_array($this->request->getPost('type'), ['bulanan', 'tahunan'], true)
            ? (string) $this->request->getPost('type')
            : 'bulanan';
        $rent       = (float) $this->request->getPost('rent_amount');
        $deposit    = (float) $this->request->getPost('deposit_amount');
        $billingDay = (int) ($this->request->getPost('billing_day') ?: 5);
        $autoRenew  = $this->request->getPost('auto_renew') ? 1 : 0;

        $errors = [];
        if ($tenantId <= 0) {
            $errors['tenant_id'] = 'Pilih penghuni terlebih dahulu.';
        }
        if ($roomId <= 0) {
            $errors['room_id'] = 'Pilih kamar terlebih dahulu.';
        }
        if (! $this->validDate($startDate)) {
            $errors['start_date'] = 'Tanggal mulai wajib diisi dengan format benar.';
        }
        if (! $this->validDate($endDate)) {
            $errors['end_date'] = 'Tanggal akhir wajib diisi dengan format benar.';
        }
        if ($rent <= 0) {
            $errors['rent_amount'] = 'Sewa harus lebih dari nol.';
        }
        if ($deposit < 0) {
            $errors['deposit_amount'] = 'Deposit tidak boleh negatif.';
        }
        if ($billingDay < 1 || $billingDay > 31) {
            $billingDay = 5;
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        // Lapis kedua otorisasi: penghuni & kamar harus dalam cakupan properti.
        $tenant = $this->db->table('tenants')
            ->where('id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $tenant) {
            return $this->validationError(['tenant_id' => 'Penghuni tidak ditemukan.']);
        }
        if (! $this->assertProperty($tenant)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $room = $this->db->table('rooms')->where('id', $roomId)->get()->getRowArray();

        if (! $room) {
            return $this->validationError(['room_id' => 'Kamar tidak ditemukan.']);
        }
        if (! $this->assertProperty($room)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $propertyId = (int) $room['property_id'];

        // Validasi ketersediaan & tumpang tindih periode.
        $service = new ContractService($this->db);
        $verr    = $service->validateRoom($roomId, $startDate, $endDate);

        if ($verr !== []) {
            return $this->validationError($verr);
        }

        [$contractId, $err] = $service->create([
            'property_id' => $propertyId,
            'room_id'     => $roomId,
            'tenant_id'   => $tenantId,
            'type'        => $type,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'rent_amount' => $rent,
            'billing_cycle' => $type,
            'billing_day'   => $billingDay,
            'deposit_amount'=> $deposit,
            'auto_renew'  => $autoRenew,
            'services'    => $this->readServices(),
        ]);

        if ($err !== null || $contractId <= 0) {
            return $this->error($err ?? 'Gagal menyimpan kontrak.', null, 422);
        }

        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();

        // Tagihan pertama (deposit + sewa) — dokumen bisnis §8.1 langkah 3.
        // Idempoten: dedupe_key kontrak+periode dicek BillingService.
        $this->db->transBegin();
        try {
            (new BillingService($this->db))->createFromContract(
                $contract,
                (int) date('n', strtotime($startDate)),
                (int) date('Y', strtotime($startDate))
            );
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'tagihan pertama kontrak {id} gagal: {m}', [
                'id' => $contractId,
                'm'  => $e->getMessage(),
            ]);
        }

        $this->logActivity('kontrak', 'dibuat', $contractId, null, [
            'contract_number' => $contract['contract_number'],
            'room_id'         => $roomId,
            'tenant_id'       => $tenantId,
            'rent_amount'     => $rent,
        ], $propertyId);

        return $this->success(
            'Kontrak ' . $contract['contract_number'] . ' dibuat.',
            ['redirect' => site_url('manager/contracts/' . $contractId)]
        );
    }

    public function show(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract; // pesan error JSON (404/403)
        }

        $services = $this->db->table('contract_services')
            ->where('contract_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $deposit = $this->db->table('deposits')
            ->where('contract_id', $id)
            ->get()
            ->getRowArray();

        $invoices = $this->db->table('invoices')
            ->where('contract_id', $id)
            ->orderBy('period_year', 'ASC')
            ->orderBy('period_month', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $tunggakan = 0.0;
        foreach ($invoices as $inv) {
            if (in_array($inv['status'], ['terbit', 'sebagian', 'jatuh_tempo'], true)) {
                $tunggakan += max(0, (float) $inv['total'] - (float) $inv['paid_amount']);
            }
        }

        $inventory = $this->db->table('inventory_items')
            ->where('room_id', (int) $contract['room_id'])
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $availableRooms = [];
        if ($contract['status'] === 'aktif') {
            $availableRooms = $this->db->table('rooms')
                ->where('property_id', (int) $contract['property_id'])
                ->where('status', 'tersedia')
                ->where('id !=', (int) $contract['room_id'])
                ->orderBy('room_number', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('manager/contracts/show', [
            'title'          => 'Kontrak ' . $contract['contract_number'],
            'contract'       => $contract,
            'services'       => $services,
            'deposit'        => $deposit,
            'invoices'       => $invoices,
            'tunggakan'      => $tunggakan,
            'inventory'      => $inventory,
            'availableRooms' => $availableRooms,
        ]);
    }

    public function edit(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }
        if ($contract['status'] !== 'draft') {
            return $this->error('Hanya kontrak berstatus draft yang dapat diubah.', null, 422);
        }

        return view('manager/contracts/form', [
            'row'      => $contract,
            'services' => $this->db->table('contract_services')
                ->where('contract_id', $id)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function update(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }
        if ($contract['status'] !== 'draft') {
            return $this->error('Hanya kontrak berstatus draft yang dapat diubah.', null, 422);
        }

        $startDate = trim((string) $this->request->getPost('start_date'));
        $endDate   = trim((string) $this->request->getPost('end_date'));
        $type      = in_array($this->request->getPost('type'), ['bulanan', 'tahunan'], true)
            ? (string) $this->request->getPost('type')
            : 'bulanan';
        $rent       = (float) $this->request->getPost('rent_amount');
        $deposit    = (float) $this->request->getPost('deposit_amount');
        $billingDay = (int) ($this->request->getPost('billing_day') ?: 5);
        $autoRenew  = $this->request->getPost('auto_renew') ? 1 : 0;

        $errors = [];
        if (! $this->validDate($startDate)) {
            $errors['start_date'] = 'Tanggal mulai wajib diisi dengan format benar.';
        }
        if (! $this->validDate($endDate)) {
            $errors['end_date'] = 'Tanggal akhir wajib diisi dengan format benar.';
        }
        if ($rent <= 0) {
            $errors['rent_amount'] = 'Sewa harus lebih dari nol.';
        }
        if ($deposit < 0) {
            $errors['deposit_amount'] = 'Deposit tidak boleh negatif.';
        }
        if ($billingDay < 1 || $billingDay > 31) {
            $billingDay = 5;
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $service = new ContractService($this->db);
        $verr    = $service->validateRoom(
            (int) $contract['room_id'],
            $startDate,
            $endDate,
            $id
        );

        if ($verr !== []) {
            return $this->validationError($verr);
        }

        $new = [
            'type'          => $type,
            'billing_cycle' => $type,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'rent_amount'   => $rent,
            'deposit_amount'=> $deposit,
            'billing_day'   => $billingDay,
            'auto_renew'    => $autoRenew,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();

        try {
            $this->db->table('contracts')->where('id', $id)->update($new);

            // Biaya tetap: ganti seluruh baris (data masih draft, aman).
            $this->db->table('contract_services')->where('contract_id', $id)->delete();
            foreach ($this->readServices() as $svc) {
                $this->db->table('contract_services')->insert([
                    'contract_id'  => $id,
                    'name'         => $svc['name'],
                    'amount'       => $svc['amount'],
                    'is_recurring' => $svc['is_recurring'],
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            // Deposit (belum diterima) menyesuaikan nominal baru.
            $this->db->table('deposits')
                ->where('contract_id', $id)
                ->where('status', 'belum_dibayar')
                ->update([
                    'amount'     => $deposit,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->error('Gagal memperbarui kontrak: ' . $e->getMessage(), null, 500);
        }

        $this->logActivity('kontrak', 'diubah', $id, [
            'start_date'  => $contract['start_date'],
            'end_date'    => $contract['end_date'],
            'rent_amount' => $contract['rent_amount'],
            'status'      => $contract['status'],
        ], $new, (int) $contract['property_id']);

        return $this->success('Kontrak diperbarui.');
    }

    public function delete(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }
        if (! in_array($contract['status'], ['draft', 'dibatalkan'], true)) {
            return $this->error('Hanya kontrak draft atau dibatalkan yang dapat dihapus.', null, 422);
        }

        $invoiceCount = $this->db->table('invoices')->where('contract_id', $id)->countAllResults();
        if ($invoiceCount > 0) {
            return $this->error('Kontrak memiliki ' . $invoiceCount . ' tagihan dan tidak dapat dihapus. Gunakan pengakhiran kontrak.', null, 422);
        }

        $deposit = $this->db->table('deposits')->where('contract_id', $id)->get()->getRowArray();
        if ($deposit && $deposit['status'] !== 'belum_dibayar') {
            return $this->error('Deposit kontrak ini sudah diproses dan tidak dapat dihapus.', null, 422);
        }

        $this->db->transBegin();

        try {
            $this->db->table('contract_services')->where('contract_id', $id)->delete();
            $this->db->table('deposits')->where('contract_id', $id)->delete();
            $this->db->table('contracts')->where('id', $id)->delete();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->error('Gagal menghapus kontrak: ' . $e->getMessage(), null, 500);
        }

        $this->logActivity('kontrak', 'dihapus', $id, [
            'contract_number' => $contract['contract_number'],
            'status'          => $contract['status'],
        ], null, (int) $contract['property_id']);

        return $this->success('Kontrak dihapus.');
    }

    // ------------------------------------------------------------------
    // Aksi siklus hidup
    // ------------------------------------------------------------------

    public function activate(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $ok = (new ContractService($this->db))->activate($id);

        if (! $ok) {
            return $this->error('Hanya kontrak berstatus draft yang dapat diaktifkan.', null, 422);
        }

        $this->logActivity('kontrak', 'diaktifkan', $id, ['status' => $contract['status']], ['status' => 'aktif'], (int) $contract['property_id']);

        return $this->success('Kontrak diaktifkan. Kamar ditandai terisi dan penghuni aktif.');
    }

    public function renew(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $newEndDate = trim((string) $this->request->getPost('end_date'));
        if ($newEndDate !== '' && ! $this->validDate($newEndDate)) {
            return $this->validationError(['end_date' => 'Tanggal berakhir baru tidak valid.']);
        }
        if ($newEndDate !== '' && strtotime($newEndDate) <= strtotime($contract['end_date'])) {
            return $this->validationError(['end_date' => 'Tanggal berakhir baru harus setelah tanggal berakhir saat ini.']);
        }

        [$newId, $err] = (new ContractService($this->db))->renew($id, $newEndDate !== '' ? $newEndDate : null);

        if ($err !== null || $newId <= 0) {
            return $this->error($err ?? 'Gagal memperpanjang kontrak.', null, 422);
        }

        $new = $this->db->table('contracts')->where('id', $newId)->get()->getRowArray();

        $this->logActivity('kontrak', 'diperpanjang', $id, [
            'status'    => $contract['status'],
            'end_date'  => $contract['end_date'],
        ], [
            'new_contract' => $new['contract_number'] ?? $newId,
            'end_date'     => $new['end_date'] ?? null,
        ], (int) $contract['property_id']);

        return $this->success(
            'Kontrak diperpanjang menjadi ' . ($new['contract_number'] ?? ('#' . $newId)) . '.',
            ['redirect' => site_url('manager/contracts/' . $newId)]
        );
    }

    public function terminate(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return $this->validationError(['reason' => 'Alasan pengakhiran wajib diisi.']);
        }

        [$ok, $msg] = (new ContractService($this->db))->terminate($id, $reason);

        if (! $ok) {
            return $this->error($msg, null, 422);
        }

        $this->logActivity('kontrak', 'diakhirkan', $id, ['status' => $contract['status']], [
            'status' => 'dibatalkan',
            'reason' => $reason,
        ], (int) $contract['property_id']);

        return $this->success($msg);
    }

    public function move(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $roomId    = (int) $this->request->getPost('room_id');
        $startDate = trim((string) $this->request->getPost('start_date'));

        $errors = [];
        if ($roomId <= 0) {
            $errors['room_id'] = 'Pilih kamar tujuan.';
        }
        if (! $this->validDate($startDate)) {
            $errors['start_date'] = 'Tanggal pindah wajib diisi.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $room = $this->db->table('rooms')->where('id', $roomId)->get()->getRowArray();
        if (! $room) {
            return $this->validationError(['room_id' => 'Kamar tujuan tidak ditemukan.']);
        }
        if (! $this->assertProperty($room)) {
            return $this->error('Akses ditolak.', null, 403);
        }
        if ((int) $room['property_id'] !== (int) $contract['property_id']) {
            return $this->validationError(['room_id' => 'Pindah kamar hanya dapat dilakukan dalam properti yang sama.']);
        }

        [$newId, $err] = (new ContractService($this->db))->move($id, $roomId, $startDate);

        if ($err !== null || $newId <= 0) {
            return $this->error($err ?? 'Gagal memindahkan kontrak.', null, 422);
        }

        $new = $this->db->table('contracts')->where('id', $newId)->get()->getRowArray();

        $this->logActivity('kontrak', 'pindah_kamar', $id, ['room_id' => (int) $contract['room_id']], [
            'room_id'       => $roomId,
            'new_contract'  => $new['contract_number'] ?? $newId,
            'start_date'    => $startDate,
        ], (int) $contract['property_id']);

        return $this->success(
            'Kontrak dipindah ke kamar ' . $room['room_number'] . '.',
            ['redirect' => site_url('manager/contracts/' . $newId)]
        );
    }

    public function checkout(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $deduction = (float) $this->request->getPost('deduction_amount');
        $dReason   = trim((string) $this->request->getPost('deduction_reason'));
        $reason    = trim((string) $this->request->getPost('reason'));

        $errors = [];
        if ($deduction < 0) {
            $errors['deduction_amount'] = 'Potongan deposit tidak boleh negatif.';
        }
        if ($deduction > 0 && $dReason === '') {
            $errors['deduction_reason'] = 'Alasan potongan wajib diisi bila ada potongan.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        [$ok, $msg] = (new ContractService($this->db))->checkout($id, [
            'deduction_amount' => $deduction,
            'deduction_reason' => $dReason !== '' ? $dReason : null,
            'reason'           => $reason !== '' ? $reason : 'Check-out',
        ]);

        if (! $ok) {
            return $this->error($msg, null, 422);
        }

        $this->logActivity('kontrak', 'check_out', $id, ['status' => $contract['status']], [
            'status'           => 'berakhir',
            'deduction_amount' => $deduction,
            'deduction_reason' => $dReason,
        ], (int) $contract['property_id']);

        return $this->success($msg);
    }

    public function pdf(int $id)
    {
        $contract = $this->findContract($id);

        if (is_string($contract)) {
            return $contract;
        }

        $data = [
            'title'    => 'Kontrak Sewa ' . $contract['contract_number'],
            'contract' => $contract,
            'services' => $this->db->table('contract_services')
                ->where('contract_id', $id)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray(),
            'deposit'  => $this->db->table('deposits')->where('contract_id', $id)->get()->getRowArray(),
        ];

        $filename = 'kontrak-' . str_replace('/', '-', $contract['contract_number']);

        (new PdfExporter())->download('pdf/contract', $data, $filename);
    }

    // ------------------------------------------------------------------
    // Bantuan
    // ------------------------------------------------------------------

    /**
     * Muat kontrak + turunannya (penghuni, kamar, properti) dengan cakupan.
     *
     * @return array|string baris kontrak, atau respons error JSON
     */
    private function findContract(int $id)
    {
        $contract = $this->db->table('contracts')
            ->select('contracts.*, t.full_name AS tenant_name, t.phone AS tenant_phone,
                t.nik AS tenant_nik, t.email AS tenant_email, t.status AS tenant_status,
                r.room_number, r.floor, r.status AS room_status,
                p.name AS property_name, p.code AS property_code, p.address AS property_address,
                p.phone AS property_phone, p.bank_info')
            ->join('tenants t', 't.id = contracts.tenant_id')
            ->join('rooms r', 'r.id = contracts.room_id')
            ->join('properties p', 'p.id = contracts.property_id')
            ->where('contracts.id', $id)
            ->where('contracts.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $contract) {
            return $this->error('Kontrak tidak ditemukan.', null, 404);
        }
        if (! $this->assertProperty($contract)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        return $contract;
    }

    /** Baris biaya tetap dari input repeater (name, amount, is_recurring). */
    private function readServices(): array
    {
        $out = [];

        foreach ((array) $this->request->getPost('services') as $svc) {
            if (! is_array($svc)) {
                continue;
            }
            $name = trim((string) ($svc['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $out[] = [
                'name'         => mb_substr($name, 0, 120),
                'amount'       => max(0, (float) ($svc['amount'] ?? 0)),
                'is_recurring' => ! empty($svc['is_recurring']) ? 1 : 0,
            ];
        }

        return $out;
    }

    private function validDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $d = \DateTime::createFromFormat('Y-m-d', $date);

        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
