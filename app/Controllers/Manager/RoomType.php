<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Master tipe kamar (room_types) + pivot fasilitas (room_type_facilities).
 *
 * Pola standar: index (daftar), create/store, edit/update (modal),
 * delete (diblokir bila masih dipakai kamar), show (halaman detail).
 */
class RoomType extends BaseController
{
    // ------------------------------------------------------------------
    // Halaman
    // ------------------------------------------------------------------

    public function index()
    {
        return view('manager/room_types/index', [
            'title'      => 'Tipe Kamar',
            'propertyId' => $this->propertyId(),
        ]);
    }

    public function create()
    {
        return view('manager/room_types/form', [
            'row'        => null,
            'facilities' => $this->facilities(),
            'selected'   => [],
        ]);
    }

    public function show(int $id)
    {
        $row = $this->db->table('room_types')
            ->select('room_types.*, (SELECT COUNT(*) FROM rooms WHERE room_type_id = room_types.id) AS room_count')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if (! $row) {
            return $this->error('Tipe kamar tidak ditemukan.', null, 404);
        }
        if (! $this->guard($row)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $row['facilities'] = $this->db->table('room_type_facilities rtf')
            ->select('f.id, f.name, f.category, f.icon')
            ->join('facilities f', 'f.id = rtf.facility_id')
            ->where('rtf.room_type_id', $id)
            ->orderBy('f.category', 'ASC')
            ->orderBy('f.name', 'ASC')
            ->get()
            ->getResultArray();

        $row['rooms'] = $this->db->table('rooms')
            ->where('room_type_id', $id)
            ->orderBy('floor', 'ASC')
            ->orderBy('room_number', 'ASC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('manager/room_types/show', [
            'title' => 'Tipe Kamar ' . $row['name'],
            'row'   => $row,
        ]);
    }

    // ------------------------------------------------------------------
    // Simpan
    // ------------------------------------------------------------------

    public function store()
    {
        $pid = $this->propertyId();
        if ($pid === null) {
            return $this->error('Properti aktif belum dipilih.', null, 400);
        }

        $raw    = $this->fetch();
        $errors = $this->validateInput($raw);

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $data = $this->normalize($raw);
        $now  = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $this->db->table('room_types')->insert($data + [
            'property_id' => $pid,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $id = (int) $this->db->insertID();

        $this->syncFacilities($id, (array) $this->request->getPost('facilities'));

        $this->db->transCommit();

        $this->logActivity('tipe_kamar', 'dibuat', $id, null, [
            'name'         => $data['name'],
            'price_monthly' => $data['price_monthly'],
        ], $pid);

        return $this->success('Tipe kamar ditambahkan.');
    }

    public function edit(int $id)
    {
        $row = $this->db->table('room_types')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Tipe kamar tidak ditemukan.', null, 404);
        }
        if (! $this->guard($row)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $selected = array_map('intval', array_column(
            $this->db->table('room_type_facilities')
                ->where('room_type_id', $id)
                ->get()
                ->getResultArray(),
            'facility_id'
        ));

        return view('manager/room_types/form', [
            'row'        => $row,
            'facilities' => $this->facilities(),
            'selected'   => $selected,
        ]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('room_types')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Tipe kamar tidak ditemukan.', null, 404);
        }
        if (! $this->guard($row)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $raw    = $this->fetch();
        $errors = $this->validateInput($raw);

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $data = $this->normalize($raw);
        $now  = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $this->db->table('room_types')->where('id', $id)->update($data + ['updated_at' => $now]);
        $this->syncFacilities($id, (array) $this->request->getPost('facilities'));

        $this->db->transCommit();

        $this->logActivity('tipe_kamar', 'diubah', $id, [
            'name'          => $row['name'],
            'price_monthly' => (float) $row['price_monthly'],
        ], [
            'name'          => $data['name'],
            'price_monthly' => $data['price_monthly'],
        ], (int) $row['property_id']);

        return $this->success('Tipe kamar diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('room_types')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Tipe kamar tidak ditemukan.', null, 404);
        }
        if (! $this->guard($row)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $used = $this->db->table('rooms')->where('room_type_id', $id)->countAllResults();
        if ($used > 0) {
            return $this->error('Tipe kamar masih dipakai oleh ' . $used . ' kamar. Ubah tipe kamar tersebut terlebih dahulu.');
        }

        $this->db->transBegin();
        $this->db->table('room_type_facilities')->where('room_type_id', $id)->delete();
        $this->db->table('room_types')->where('id', $id)->delete();
        $this->db->transCommit();

        $this->logActivity('tipe_kamar', 'dihapus', $id, ['name' => $row['name']], null, (int) $row['property_id']);

        return $this->success('Tipe kamar dihapus.');
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /** Cakupan properti: wajib dalam cakupan pengguna DAN properti aktif sesi. */
    private function guard(array $row): bool
    {
        if (! $this->assertProperty($row)) {
            return false;
        }

        $active = $this->propertyId();

        return $active === null || (int) ($row['property_id'] ?? $active) === $active;
    }

    private function facilities(): array
    {
        return $this->db->table('facilities')
            ->orderBy('category', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function fetch(): array
    {
        $post = $this->request->getPost();

        return [
            'name'            => trim((string) ($post['name'] ?? '')),
            'price_monthly'   => trim((string) ($post['price_monthly'] ?? '')),
            'price_yearly'    => trim((string) ($post['price_yearly'] ?? '')),
            'size_m2'         => trim((string) ($post['size_m2'] ?? '')),
            'capacity'        => trim((string) ($post['capacity'] ?? '')),
            'deposit_default' => trim((string) ($post['deposit_default'] ?? '')),
            'description'     => trim((string) ($post['description'] ?? '')),
        ];
    }

    protected function validateInput(array $raw): array
    {
        $errors = [];

        if ($raw['name'] === '') {
            $errors['name'] = 'Nama tipe kamar wajib diisi.';
        } elseif (strlen($raw['name']) > 100) {
            $errors['name'] = 'Nama tipe kamar maksimal 100 karakter.';
        }

        if ($raw['price_monthly'] === '' || ! is_numeric($raw['price_monthly']) || (float) $raw['price_monthly'] <= 0) {
            $errors['price_monthly'] = 'Harga sewa wajib diisi dan harus lebih dari 0.';
        }

        if ($raw['price_yearly'] !== '' && (! is_numeric($raw['price_yearly']) || (float) $raw['price_yearly'] < 0)) {
            $errors['price_yearly'] = 'Harga tahunan harus berupa angka positif.';
        }

        if ($raw['size_m2'] !== '' && (! is_numeric($raw['size_m2']) || (float) $raw['size_m2'] <= 0)) {
            $errors['size_m2'] = 'Ukuran kamar harus berupa angka lebih dari 0.';
        }

        if ($raw['capacity'] !== '' && (int) $raw['capacity'] < 1) {
            $errors['capacity'] = 'Kapasitas minimal 1 orang.';
        }

        if ($raw['deposit_default'] !== '' && (! is_numeric($raw['deposit_default']) || (float) $raw['deposit_default'] < 0)) {
            $errors['deposit_default'] = 'Deposit tidak boleh negatif.';
        }

        return $errors;
    }

    private function normalize(array $raw): array
    {
        return [
            'name'            => $raw['name'],
            'price_monthly'   => (float) $raw['price_monthly'],
            'price_yearly'    => $raw['price_yearly'] === '' ? null : (float) $raw['price_yearly'],
            'size_m2'         => $raw['size_m2'] === '' ? null : (float) $raw['size_m2'],
            'capacity'        => $raw['capacity'] === '' ? 1 : max(1, (int) $raw['capacity']),
            'deposit_default' => $raw['deposit_default'] === '' ? 0.0 : (float) $raw['deposit_default'],
            'description'     => $raw['description'] === '' ? null : $raw['description'],
        ];
    }

    /** Ganti seluruh isi pivot fasilitas untuk satu tipe kamar. */
    private function syncFacilities(int $roomTypeId, array $posted): void
    {
        $this->db->table('room_type_facilities')->where('room_type_id', $roomTypeId)->delete();

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $posted),
            static fn (int $v): bool => $v > 0
        )));

        if ($ids === []) {
            return;
        }

        $valid = $this->db->table('facilities')->whereIn('id', $ids)->pluck('id');
        $now   = date('Y-m-d H:i:s');

        foreach ($valid as $facilityId) {
            $this->db->table('room_type_facilities')->insert([
                'room_type_id' => $roomTypeId,
                'facility_id'  => (int) $facilityId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }
}
