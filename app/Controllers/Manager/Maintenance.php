<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Perawatan kamar/properti: korektif & preventif, biaya terhubung pengeluaran.
 */
class Maintenance extends BaseController
{
    public function index()
    {
        return view('manager/maintenance/index', ['title' => 'Perawatan']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('maintenance_records m')
            ->select('m.*, r.room_number')
            ->join('rooms r', 'r.id = m.room_id', 'left')
            ->where('m.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Perawatan tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/maintenance/show', [
            'title' => 'Perawatan ' . esc($row['title'] ?? $row['type']),
            'row'   => $row,
        ]);
    }

    public function create()
    {
        $rooms = $this->db->table('rooms')
            ->where('property_id', $this->propertyId())
            ->orderBy('room_number', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/maintenance/form', ['row' => null, 'rooms' => $rooms]);
    }

    public function store()
    {
        $errors = [];
        $type     = (string) $this->request->getPost('type');
        $title    = trim((string) $this->request->getPost('title'));
        $scheduled= $this->request->getPost('scheduled_date');
        $technician = trim((string) $this->request->getPost('technician'));
        $cost     = (float) $this->request->getPost('cost');
        $roomId   = (int) $this->request->getPost('room_id');

        if (! in_array($type, ['korektif', 'preventif'], true)) {
            $errors['type'] = 'Tipe perawatan tidak valid.';
        }
        if ($title === '') {
            $errors['title'] = 'Judul perawatan wajib diisi.';
        }
        if ($scheduled === '') {
            $errors['scheduled_date'] = 'Tanggal terjadwal wajib diisi.';
        }
        if ($cost < 0) {
            $errors['cost'] = 'Biaya tidak boleh negatif.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();
        try {
            $maintId = (int) $this->db->table('maintenance_records')->insertGetId([
                'property_id'     => $this->propertyId(),
                'room_id'         => $roomId ?: null,
                'type'            => $type,
                'title'           => $title,
                'scheduled_date'  => $scheduled,
                'completed_date'  => null,
                'technician'      => $technician ?: null,
                'cost'            => $cost,
                'status'          => 'terjadwal',
                'notes'           => null,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->logActivity('perawatan', 'dibuat', $maintId, null, [
                'type' => $type, 'title' => $title, 'cost' => $cost,
            ], $this->propertyId());

            return $this->success('Perawatan terjadwal.', ['id' => $maintId]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menjadwalkan perawatan: ' . $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $row = $this->db->table('maintenance_records')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Perawatan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $rooms = $this->db->table('rooms')
            ->where('property_id', $this->propertyId())
            ->orderBy('room_number', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/maintenance/form', ['row' => $row, 'rooms' => $rooms]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('maintenance_records')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Perawatan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $cost = (float) $this->request->getPost('cost');
        if ($cost < 0) {
            return $this->validationError(['cost' => 'Biaya tidak boleh negatif.']);
        }

        $this->db->table('maintenance_records')->where('id', $id)->update([
            'type'            => (string) $this->request->getPost('type'),
            'title'           => trim((string) $this->request->getPost('title')),
            'scheduled_date'  => $this->request->getPost('scheduled_date'),
            'completed_date'  => $this->request->getPost('completed_date') ?: null,
            'technician'      => trim((string) $this->request->getPost('technician')) ?: null,
            'cost'            => $cost,
            'status'          => (string) $this->request->getPost('status'),
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('perawatan', 'diubah', $id, null, null, $row['property_id']);

        return $this->success('Perawatan diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('maintenance_records')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Perawatan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $this->db->table('maintenance_records')->where('id', $id)->delete();

        $this->logActivity('perawatan', 'dihapus', $id, $row, null, $row['property_id']);

        return $this->success('Perawatan dihapus.');
    }
}
