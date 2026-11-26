<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

/**
 * Kamar: daftar, tambah, ubah, hapus, detail, tambah massal, ubah status.
 * Semua query discoping property_id (IDOR-safe).
 */
class Room extends BaseController
{
    private const STATUSES = ['tersedia', 'terisi', 'perawatan', 'nonaktif'];

    public function index()
    {
        return view('manager/rooms/index', ['title' => 'Denah & Daftar Kamar']);
    }

    public function create()
    {
        $roomTypes = $this->db->table('room_types')
            ->where('property_id', $this->propertyId())
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/rooms/form', [
            'row'       => null,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function store()
    {
        $errors = $this->validateRoom($this->request->getPost(), null);
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $photo = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['photo'], 'rooms', 'photo');
            if ($err !== null) {
                return $this->validationError(['photo' => $err]);
            }
            $photo = $name;
        }

        $data = [
            'property_id'  => $this->propertyId(),
            'room_type_id' => (int) $this->request->getPost('room_type_id'),
            'room_number'  => trim((string) $this->request->getPost('room_number')),
            'floor'        => (int) $this->request->getPost('floor'),
            'price_override' => $this->request->getPost('price_override') !== ''
                ? (float) $this->request->getPost('price_override') : null,
            'status'       => (string) $this->request->getPost('status'),
            'photo'        => $photo,
            'notes'        => trim((string) $this->request->getPost('notes')) ?: null,
        ];

        $this->db->transBegin();
        try {
            $this->db->table('rooms')->insert($data);
            $roomId = (int) $this->db->insertID();
            $this->db->transCommit();

            $this->logActivity('kamar', 'dibuat', $roomId, null, $data, (int) $data['property_id']);

            return $this->success('Kamar berhasil ditambahkan.', ['id' => $roomId]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyimpan kamar: ' . $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $row = $this->db->table('rooms r')
            ->select('r.*, rt.name AS room_type_name, rt.price_monthly, rt.price_yearly,
                rt.size_m2, rt.capacity, rt.deposit_default')
            ->join('room_types rt', 'rt.id = r.room_type_id', 'left')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Kamar tidak ditemukan atau akses ditolak.', null, 404);
        }

        $contract = $this->db->table('contracts c')
            ->select('c.contract_number, c.status, c.start_date, c.end_date, c.rent_amount,
                t.full_name AS tenant_name, t.phone AS tenant_phone')
            ->join('tenants t', 't.id = c.tenant_id', 'left')
            ->where('c.room_id', $id)
            ->whereIn('c.status', ['aktif', 'draft'])
            ->where('c.deleted_at', null)
            ->orderBy('c.created_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return view('manager/rooms/show', [
            'title'    => 'Kamar ' . esc($row['room_number']),
            'row'      => $row,
            'contract' => $contract,
        ]);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('rooms')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Kamar tidak ditemukan atau akses ditolak.', null, 404);
        }

        $roomTypes = $this->db->table('room_types')
            ->where('property_id', $this->propertyId())
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/rooms/form', [
            'row'       => $row,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('rooms')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Kamar tidak ditemukan atau akses ditolak.', null, 404);
        }

        $errors = $this->validateRoom($this->request->getPost(), $id);
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $old = [
            'room_number' => $row['room_number'],
            'status'      => $row['status'],
            'price_override' => $row['price_override'],
        ];

        $data = [
            'room_type_id'  => (int) $this->request->getPost('room_type_id'),
            'room_number'   => trim((string) $this->request->getPost('room_number')),
            'floor'         => (int) $this->request->getPost('floor'),
            'price_override'=> $this->request->getPost('price_override') !== ''
                ? (float) $this->request->getPost('price_override') : null,
            'status'        => (string) $this->request->getPost('status'),
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
        ];

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['photo'], 'rooms', 'photo');
            if ($err !== null) {
                return $this->validationError(['photo' => $err]);
            }
            $data['photo'] = $name;
        }

        $this->db->transBegin();
        try {
            $this->db->table('rooms')->where('id', $id)->update($data);
            $this->db->transCommit();

            $this->logActivity('kamar', 'diubah', $id, $old, $data, (int) $row['property_id']);

            return $this->success('Kamar diperbarui.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal memperbarui kamar: ' . $e->getMessage());
        }
    }

    public function delete(int $id)
    {
        $row = $this->db->table('rooms')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Kamar tidak ditemukan atau akses ditolak.', null, 404);
        }

        $hasContract = $this->db->table('contracts')
            ->where('room_id', $id)
            ->whereIn('status', ['aktif', 'draft'])
            ->where('deleted_at', null)
            ->countAllResults() > 0;

        if ($hasContract) {
            return $this->error('Kamar tidak dapat dihapus karena masih memiliki kontrak aktif.');
        }

        $this->db->table('rooms')->where('id', $id)->delete();

        $this->logActivity('kamar', 'dihapus', $id, $row, null, (int) $row['property_id']);

        return $this->success('Kamar dihapus.');
    }

    public function bulk()
    {
        $propertyId = $this->propertyId();
        $roomTypeId = (int) $this->request->getPost('room_type_id');
        $startNum   = (int) $this->request->getPost('start_number');
        $count      = (int) $this->request->getPost('count');
        $floor      = (int) $this->request->getPost('floor');
        $status     = (string) $this->request->getPost('status');

        if (! in_array($status, self::STATUSES, true)) {
            $status = 'tersedia';
        }
        if ($count <= 0 || $count > 100) {
            return $this->validationError(['count' => 'Jumlah kamar harus antara 1 dan 100.']);
        }

        $exists = $this->db->table('rooms')
            ->where('property_id', $propertyId)
            ->where('room_number', sprintf('%03d', $startNum))
            ->get()
            ->getRow();
        if ($exists) {
            return $this->validationError(['start_number' => 'Nomor kamar awal sudah terdaftar.']);
        }

        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'property_id'  => $propertyId,
                'room_type_id' => $roomTypeId,
                'room_number'  => sprintf('%03d', $startNum + $i),
                'floor'        => $floor,
                'status'       => $status,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ];
        }

        $this->db->transBegin();
        try {
            $this->db->table('rooms')->insertBatch($rows);
            $this->db->transCommit();

            $this->logActivity('kamar', 'tambah_massal', null, null, [
                'count'  => $count,
                'dari'   => $startNum,
                'sampai' => $startNum + $count - 1,
            ], $propertyId);

            return $this->success("$count kamar berhasil ditambahkan.");
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menambahkan kamar massal: ' . $e->getMessage());
        }
    }

    public function status(int $id)
    {
        $row = $this->db->table('rooms')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Kamar tidak ditemukan atau akses ditolak.', null, 404);
        }

        $newStatus = (string) $this->request->getPost('status');
        if (! in_array($newStatus, self::STATUSES, true)) {
            return $this->validationError(['status' => 'Status kamar tidak valid.']);
        }

        // Jika diubah ke terisi, pastikan tidak ada kontrak aktif lain di kamar ini.
        if ($newStatus === 'terisi') {
            $ada = $this->db->table('contracts')
                ->where('room_id', $id)
                ->where('status', 'aktif')
                ->where('deleted_at', null)
                ->countAllResults() > 0;
            if (! $ada) {
                return $this->error('Kamar tidak dapat diatur terisi tanpa kontrak aktif.');
            }
        }

        $old = $row['status'];
        $this->db->table('rooms')->where('id', $id)->update([
            'status'       => $newStatus,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('kamar', 'status_ubah', $id, ['status' => $old], ['status' => $newStatus],
            (int) $row['property_id']);

        return $this->success("Status kamar diubah ke $newStatus.");
    }

    // ------------------------------------------------------------------
    // Validasi form kamar
    // ------------------------------------------------------------------

    private function validateRoom(array $post, ?int $roomId): array
    {
        $errors = [];
        $roomNumber = trim((string) ($post['room_number'] ?? ''));
        if ($roomNumber === '') {
            $errors['room_number'] = 'Nomor kamar wajib diisi.';
        }

        $roomTypeId = (int) ($post['room_type_id'] ?? 0);
        if ($roomTypeId <= 0) {
            $errors['room_type_id'] = 'Tipe kamar wajib dipilih.';
        }

        $status = (string) ($post['status'] ?? '');
        if (! in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Status kamar tidak valid.';
        }

        // Cek duplikasi nomor kamar dalam properti yang sama
        if ($roomNumber !== '') {
            $q = $this->db->table('rooms')
                ->where('property_id', $this->propertyId())
                ->where('room_number', $roomNumber);
            if ($roomId) {
                $q->where('id !=', $roomId);
            }
            if ($q->countAllResults() > 0) {
                $errors['room_number'] = 'Nomor kamar sudah terdaftar di properti ini.';
            }
        }

        return $errors;
    }
}
