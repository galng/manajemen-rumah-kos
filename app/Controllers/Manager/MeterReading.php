<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Meteran listrik & air per kamar per periode.
 */
class MeterReading extends BaseController
{
    public function index()
    {
        return view('manager/meter_readings/index', ['title' => 'Meteran']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('meter_readings mr')
            ->select('mr.*, r.room_number, r.property_id')
            ->join('rooms r', 'r.id = mr.room_id')
            ->where('mr.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Meteran tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/meter_readings/show', [
            'title' => 'Meteran ' . esc($row['room_number']),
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

        return view('manager/meter_readings/form', ['row' => null, 'rooms' => $rooms]);
    }

    public function store()
    {
        $errors = [];
        $roomId  = (int) $this->request->getPost('room_id');
        $type    = (string) $this->request->getPost('type');
        $month   = (int) $this->request->getPost('period_month');
        $year    = (int) $this->request->getPost('period_year');
        $prev    = (float) $this->request->getPost('previous_value');
        $curr    = (float) $this->request->getPost('current_value');
        $rate    = (float) $this->request->getPost('rate');

        $room = $this->db->table('rooms')->where('id', $roomId)->get()->getRowArray();
        if (! $room || ! $this->assertProperty($room)) {
            return $this->error('Kamar tidak ditemukan atau milik properti lain.', null, 404);
        }
        if (! in_array($type, ['listrik', 'air'], true)) {
            $errors['type'] = 'Tipe meteran tidak valid.';
        }
        if ($month < 1 || $month > 12 || $year < 2000) {
            $errors['period_month'] = 'Bulan/tahun tidak valid.';
        }
        if ($curr < $prev) {
            $errors['current_value'] = 'Nilai sekarang tidak boleh lebih kecil dari nilai sebelumnya.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $amount = ($curr - $prev) * $rate;

        // Cek duplikasi periode untuk kamar yang sama
        $exists = $this->db->table('meter_readings')
            ->where('room_id', $roomId)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->countAllResults() > 0;
        if ($exists) {
            return $this->validationError(['period_month' => 'Meteran periode ini sudah tersedia untuk kamar ini.']);
        }

        $this->db->transBegin();
        try {
            $this->db->table('meter_readings')->insert([
                'room_id'        => $roomId,
                'type'           => $type,
                'period_month'   => $month,
                'period_year'    => $year,
                'previous_value' => $prev,
                'current_value'  => $curr,
                'rate'           => $rate,
                'amount'         => $amount,
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $this->db->transCommit();

            $this->logActivity('meteran', 'dibuat', $roomId, null, [
                'type' => $type, 'periode' => "$month/$year", 'amount' => $amount,
            ], (int) $room['property_id']);

            return $this->success('Pembacaan meteran berhasil disimpan.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyimpan meteran: ' . $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $row = $this->db->table('meter_readings')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty(['property_id' => $this->roomPropertyId($id)])) {
            return $this->error('Meteran tidak ditemukan atau akses ditolak.', null, 404);
        }

        $rooms = $this->db->table('rooms')
            ->where('property_id', $this->propertyId())
            ->orderBy('room_number', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/meter_readings/form', ['row' => $row, 'rooms' => $rooms]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('meter_readings')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty(['property_id' => $this->roomPropertyId($id)])) {
            return $this->error('Meteran tidak ditemukan atau akses ditolak.', null, 404);
        }

        $curr = (float) $this->request->getPost('current_value');
        $prev = (float) $this->request->getPost('previous_value');
        $rate = (float) $this->request->getPost('rate');

        if ($curr < $prev) {
            return $this->validationError(['current_value' => 'Nilai sekarang tidak boleh lebih kecil.']);
        }

        $this->db->table('meter_readings')->where('id', $id)->update([
            'previous_value' => $prev,
            'current_value'  => $curr,
            'rate'           => $rate,
            'amount'         => ($curr - $prev) * $rate,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('meteran', 'diubah', $id, null, null, $this->roomPropertyId($id));

        return $this->success('Meteran diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('meter_readings')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty(['property_id' => $this->roomPropertyId($id)])) {
            return $this->error('Meteran tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['invoice_id'] !== null) {
            return $this->error('Meteran yang sudah ditagihkan tidak dapat dihapus.');
        }

        $propId = $this->roomPropertyId($id);
        $this->db->table('meter_readings')->where('id', $id)->delete();

        $this->logActivity('meteran', 'dihapus', $id, $row, null, $propId);

        return $this->success('Meteran dihapus.');
    }

    private function roomPropertyId(int $meterId): ?int
    {
        $row = $this->db->table('meter_readings mr')
            ->join('rooms r', 'r.id = mr.room_id')
            ->where('mr.id', $meterId)
            ->select('r.property_id')
            ->get()
            ->getRowArray();
        return $row ? (int) $row['property_id'] : null;
    }
}
