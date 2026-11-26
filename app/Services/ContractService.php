<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Siklus kontrak sewa: pembuatan, validasi tumpang tindih, aktivasi,
 * perpanjangan, pindah kamar, pengakhiran, dan check-out.
 */
class ContractService
{
    public function __construct(private BaseConnection $db)
    {
    }

    /**
     * Validasi pembuatan kontrak pada sebuah kamar.
     *
     * @return array<string,string> galat per field (kosong = valid)
     */
    public function validateRoom(int $roomId, string $startDate, string $endDate, ?int $excludeContractId = null): array
    {
        $errors = [];
        $room   = $this->db->table('rooms')->where('id', $roomId)->get()->getRowArray();

        if (! $room) {
            return ['room_id' => 'Kamar tidak ditemukan.'];
        }

        if (! in_array($room['status'], ['tersedia', 'perawatan'], true)) {
            $errors['room_id'] = 'Kamar berstatus "' . $room['status'] . '" dan tidak dapat diambil.';
        }

        // Tumpang tindih dengan kontrak aktif lain pada kamar yang sama.
        $builder = $this->db->table('contracts')
            ->where('room_id', $roomId)
            ->whereIn('status', ['draft', 'aktif'])
            ->where('start_date <=', $endDate)
            ->where('end_date >=', $startDate);

        if ($excludeContractId !== null) {
            $builder->where('id !=', $excludeContractId);
        }

        if ($builder->countAllResults() > 0) {
            $errors['start_date'] = 'Periode bertumpang tindih dengan kontrak lain pada kamar ini.';
        }

        if (strtotime($endDate) <= strtotime($startDate)) {
            $errors['end_date'] = 'Tanggal berakhir harus setelah tanggal mulai.';
        }

        return $errors;
    }

    /**
     * Buat kontrak (draft) + record deposit + tagihan pertama.
     *
     * @param array $data
     * @return array{0:int,1:?string} [contract_id, galat]
     */
    public function create(array $data): array
    {
        $errors = $this->validateRoom(
            (int) $data['room_id'],
            $data['start_date'],
            $data['end_date']
        );

        if ($errors !== []) {
            return [0, implode(' ', $errors)];
        }

        $this->db->transBegin();

        try {
            $this->db->table('contracts')->insert([
                'contract_number'      => berikutnya_nomor('contracts', 'contract_number', 'KTR'),
                'property_id'          => (int) $data['property_id'],
                'room_id'              => (int) $data['room_id'],
                'tenant_id'            => (int) $data['tenant_id'],
                'previous_contract_id' => $data['previous_contract_id'] ?? null,
                'type'                 => $data['type'] ?? 'bulanan',
                'start_date'           => $data['start_date'],
                'end_date'             => $data['end_date'],
                'rent_amount'          => (float) $data['rent_amount'],
                'billing_cycle'        => $data['billing_cycle'] ?? 'bulanan',
                'billing_day'          => (int) ($data['billing_day'] ?? 5),
                'deposit_amount'       => (float) ($data['deposit_amount'] ?? 0),
                'auto_renew'           => ! empty($data['auto_renew']) ? 1 : 0,
                'status'               => 'draft',
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
            $contractId = (int) $this->db->insertID();

            // Biaya tambahan tetap
            foreach (($data['services'] ?? []) as $svc) {
                if (trim($svc['name'] ?? '') === '') {
                    continue;
                }
                $this->db->table('contract_services')->insert([
                    'contract_id'  => $contractId,
                    'name'         => $svc['name'],
                    'amount'       => (float) ($svc['amount'] ?? 0),
                    'is_recurring' => ! empty($svc['is_recurring']) ? 1 : 0,
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            // Record deposit
            $this->db->table('deposits')->insert([
                'contract_id'      => $contractId,
                'amount'           => (float) ($data['deposit_amount'] ?? 0),
                'status'           => 'belum_dibayar',
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            return [$contractId, null];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [0, 'Gagal menyimpan kontrak: ' . $e->getMessage()];
        }
    }

    /**
     * Aktifkan kontrak: kamar → terisi, penghuni → aktif.
     * Dipanggil setelah pembayaran pertama terverifikasi (atau manual).
     */
    public function activate(int $contractId): bool
    {
        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $contract || $contract['status'] !== 'draft') {
            return false;
        }

        $this->db->transBegin();

        try {
            $this->db->table('contracts')->where('id', $contractId)->update([
                'status'     => 'aktif',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('rooms')->where('id', (int) $contract['room_id'])->update([
                'status'     => 'terisi',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('tenants')->where('id', (int) $contract['tenant_id'])->update([
                'status'     => 'aktif',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'activate contract gagal: {m}', ['m' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Perpanjangan: kontrak baru mulai H+1 dari kontrak lama, tertaut.
     *
     * @return array{0:int,1:?string} [kontrak_baru_id, galat]
     */
    public function renew(int $contractId, ?string $newEndDate = null): array
    {
        $old = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $old || $old['status'] !== 'aktif') {
            return [0, 'Hanya kontrak aktif yang dapat diperpanjang.'];
        }

        $start = date('Y-m-d', strtotime($old['end_date'] . ' +1 day'));
        $end   = $newEndDate ?: date('Y-m-d', strtotime($start . ' +1 month -1 day'));

        [$newId, $err] = $this->create([
            'property_id'          => (int) $old['property_id'],
            'room_id'              => (int) $old['room_id'],
            'tenant_id'            => (int) $old['tenant_id'],
            'previous_contract_id' => (int) $old['id'],
            'type'                 => $old['type'],
            'start_date'           => $start,
            'end_date'             => $end,
            'rent_amount'          => $old['rent_amount'],
            'billing_cycle'        => $old['billing_cycle'],
            'billing_day'          => $old['billing_day'],
            'deposit_amount'       => $old['deposit_amount'],
            'auto_renew'           => $old['auto_renew'],
            'services'             => $this->db->table('contract_services')->where('contract_id', $contractId)->get()->getResultArray(),
        ]);

        if ($err !== null) {
            return [0, $err];
        }

        // Pindahkan deposit ke kontrak baru.
        $this->db->table('deposits')->where('contract_id', $contractId)->update([
            'contract_id' => $newId,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Kontrak lama ditutup.
        $this->db->table('contracts')->where('id', $contractId)->update([
            'status'     => 'berakhir',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [$newId, null];
    }

    /**
     * Pindah kamar: tutup kontrak lama, buat kontrak baru pada kamar lain,
     * deposit ikut pindah, status kamar lama → tersedia.
     *
     * @return array{0:int,1:?string}
     */
    public function move(int $contractId, int $newRoomId, string $startDate): array
    {
        $old = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $old || $old['status'] !== 'aktif') {
            return [0, 'Hanya kontrak aktif yang dapat dipindahkan.'];
        }

        $errors = $this->validateRoom($newRoomId, $startDate, $old['end_date'], $contractId);
        if ($errors !== []) {
            return [0, implode(' ', $errors)];
        }

        $room = $this->db->table('rooms')->where('id', $newRoomId)->get()->getRowArray();

        $this->db->transBegin();

        try {
            // Tutup kontrak lama
            $this->db->table('contracts')->where('id', $contractId)->update([
                'status'             => 'berakhir',
                'terminated_at'      => date('Y-m-d H:i:s'),
                'termination_reason' => 'Pindah kamar ke ' . $room['room_number'],
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('rooms')->where('id', (int) $old['room_id'])->update([
                'status'     => 'tersedia',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [0, 'Gagal memindahkan kontrak: ' . $e->getMessage()];
        }

        // Buat kontrak baru (harga dari kamar baru / tipe barunya)
        $price = $room['price_override'] ?? null;
        if ($price === null && $room['room_type_id']) {
            $price = $this->db->table('room_types')->where('id', (int) $room['room_type_id'])->get()->getRow()->price_monthly;
        }

        [$newId, $err] = $this->create([
            'property_id'          => (int) $old['property_id'],
            'room_id'              => $newRoomId,
            'tenant_id'            => (int) $old['tenant_id'],
            'previous_contract_id' => (int) $old['id'],
            'type'                 => $old['type'],
            'start_date'           => $startDate,
            'end_date'             => $old['end_date'],
            'rent_amount'          => (float) ($price ?: $old['rent_amount']),
            'billing_cycle'        => $old['billing_cycle'],
            'billing_day'          => $old['billing_day'],
            'deposit_amount'       => $old['deposit_amount'],
            'auto_renew'           => $old['auto_renew'],
            'services'             => $this->db->table('contract_services')->where('contract_id', $contractId)->get()->getResultArray(),
        ]);

        if ($err !== null) {
            return [0, $err];
        }

        // Pindahkan deposit
        $this->db->table('deposits')->where('contract_id', $contractId)->update([
            'contract_id' => $newId,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Aktifkan langsung (sudah ada penghuni)
        $this->activate($newId);
        $this->db->table('rooms')->where('id', $newRoomId)->update([
            'status'     => 'terisi',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [$newId, null];
    }

    /**
     * Akhiri kontrak lebih awal.
     *
     * @return array{0:bool,1:string}
     */
    public function terminate(int $contractId, string $reason): array
    {
        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $contract || ! in_array($contract['status'], ['aktif', 'draft'], true)) {
            return [false, 'Kontrak tidak dapat diakhiri.'];
        }

        if (trim($reason) === '') {
            return [false, 'Alasan pengakhiran wajib diisi.'];
        }

        $this->db->transBegin();

        try {
            $this->db->table('contracts')->where('id', $contractId)->update([
                'status'             => 'dibatalkan',
                'terminated_at'      => date('Y-m-d H:i:s'),
                'termination_reason' => $reason,
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('rooms')->where('id', (int) $contract['room_id'])->update([
                'status'     => 'tersedia',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            return [true, 'Kontrak diakhiri dan kamar dikembalikan ke status tersedia.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [false, 'Gagal mengakhiri kontrak: ' . $e->getMessage()];
        }
    }

    /**
     * Check-out: tutup kontrak, selesaikan deposit, kamar → tersedia,
     * penghuni → nonaktif, berita acara PDF.
     *
     * @param array $data deduction_amount, deduction_reason, refund_amount, refund_status
     * @return array{0:bool,1:string}
     */
    public function checkout(int $contractId, array $data): array
    {
        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $contract || $contract['status'] !== 'aktif') {
            return [false, 'Hanya kontrak aktif yang dapat check-out.'];
        }

        $this->db->transBegin();

        try {
            // 1. Tutup kontrak
            $this->db->table('contracts')->where('id', $contractId)->update([
                'status'             => 'berakhir',
                'terminated_at'      => date('Y-m-d H:i:s'),
                'termination_reason' => $data['reason'] ?? 'Check-out',
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

            // 2. Selesaikan deposit
            $deposit = $this->db->table('deposits')->where('contract_id', $contractId)->get()->getRowArray();
            if ($deposit && in_array($deposit['status'], ['ditahan', 'belum_dibayar'], true)) {
                $deduction = (float) ($data['deduction_amount'] ?? 0);
                $refund    = max(0, (float) $deposit['amount'] - $deduction);

                $status = match (true) {
                    $deduction <= 0              => 'dikembalikan',
                    $refund <= 0                 => 'disita',
                    default                      => 'dikembalikan_sebagian',
                };

                $this->db->table('deposits')->where('id', (int) $deposit['id'])->update([
                    'status'           => $status,
                    'deduction_amount' => $deduction,
                    'deduction_reason' => $data['deduction_reason'] ?? null,
                    'refund_amount'    => $refund,
                    'refunded_at'      => $status !== 'disita' ? date('Y-m-d') : null,
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            // 3. Kamar → tersedia
            $this->db->table('rooms')->where('id', (int) $contract['room_id'])->update([
                'status'     => 'tersedia',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // 4. Penghuni → nonaktif (akses portal tetap ada untuk riwayat)
            $this->db->table('tenants')->where('id', (int) $contract['tenant_id'])->update([
                'status'     => 'nonaktif',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            return [true, 'Check-out selesai. Kamar kembali tersedia.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [false, 'Gagal check-out: ' . $e->getMessage()];
        }
    }

    /**
     * Kontrak yang melewati end_date → berakhir (spark contract:expire)
     * + pengingat H-30 dan H-7.
     *
     * @return array{ended:int, reminded:int}
     */
    public function processExpiry(string $today): array
    {
        $ended = 0;

        // Akhiri kontrak lewat tanggal
        $past = $this->db->table('contracts')
            ->where('status', 'aktif')
            ->where('end_date <', $today)
            ->get()
            ->getResultArray();

        foreach ($past as $c) {
            $this->db->transBegin();
            $this->db->table('contracts')->where('id', (int) $c['id'])->update([
                'status'     => 'berakhir',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->table('rooms')->where('id', (int) $c['room_id'])->update([
                'status'     => 'tersedia',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->transCommit();
            $ended++;
        }

        // Pengingat H-30 / H-7
        $reminded = 0;
        foreach ([30, 7] as $days) {
            $target = date('Y-m-d', strtotime($today . " +{$days} days"));

            $list = $this->db->table('contracts')
                ->select('contracts.*, tenants.full_name, tenants.user_id, rooms.room_number, properties.name AS property_name')
                ->join('tenants', 'tenants.id = contracts.tenant_id')
                ->join('rooms', 'rooms.id = contracts.room_id')
                ->join('properties', 'properties.id = contracts.property_id')
                ->where('contracts.status', 'aktif')
                ->where('contracts.end_date', $target)
                ->get()
                ->getResultArray();

            foreach ($list as $c) {
                // Cegah notifikasi ganda
                $exists = $this->db->table('notifications')
                    ->where('user_id', (int) $c['user_id'])
                    ->where('title', 'Kontrak berakhir H-' . $days)
                    ->where('link', '/tenant/contracts')
                    ->countAllResults();

                if ($exists > 0 || ! $c['user_id']) {
                    continue;
                }

                $this->db->table('notifications')->insert([
                    'user_id'    => (int) $c['user_id'],
                    'title'      => 'Kontrak berakhir H-' . $days,
                    'message'    => 'Kontrak ' . $c['contract_number'] . ' (kamar ' . $c['room_number']
                        . ') berakhir pada ' . tanggal_id($c['end_date']) . '.',
                    'link'       => '/tenant/contracts',
                    'is_read'    => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                $reminded++;
            }
        }

        return ['ended' => $ended, 'reminded' => $reminded];
    }
}
