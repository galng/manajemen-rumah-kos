<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Inventaris aset per kamar/properti + mutasi stok.
 */
class Inventory extends BaseController
{
    public function index()
    {
        return view('manager/inventory/index', ['title' => 'Inventaris']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('inventory_items i')
            ->select('i.*, r.room_number')
            ->join('rooms r', 'r.id = i.room_id', 'left')
            ->where('i.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/inventory/show', [
            'title' => 'Inventaris ' . esc($row['name']),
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

        return view('manager/inventory/form', ['row' => null, 'rooms' => $rooms]);
    }

    public function store()
    {
        $errors = [];
        $code    = trim((string) $this->request->getPost('code'));
        $name    = trim((string) $this->request->getPost('name'));
        $category= (string) $this->request->getPost('category');
        $qty     = (float) $this->request->getPost('quantity');
        $unit    = trim((string) $this->request->getPost('unit'));
        $cond    = (string) $this->request->getPost('condition');
        $roomId  = (int) $this->request->getPost('room_id');

        if ($code === '') { $errors['code'] = 'Kode inventaris wajib diisi.'; }
        if ($name === '') { $errors['name'] = 'Nama barang wajib diisi.'; }
        if (! in_array($condition, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
            $errors['condition'] = 'Kondisi tidak valid.';
        }
        if ($qty < 0) { $errors['quantity'] = 'Kuantitas tidak boleh negatif.'; }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();
        try {
            $itemId = (int) $this->db->table('inventory_items')->insertGetId([
                'property_id'    => $this->propertyId(),
                'room_id'        => $roomId ?: null,
                'code'           => $code,
                'name'           => $name,
                'category'       => $category,
                'quantity'       => $qty,
                'unit'           => $unit,
                'condition'      => $cond,
                'purchase_date'  => $this->request->getPost('purchase_date') ?: null,
                'purchase_price' => (float) $this->request->getPost('purchase_price'),
                'min_stock'      => (float) $this->request->getPost('min_stock'),
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

            // Catat mutasi awal
            $this->db->table('inventory_movements')->insert([
                'item_id'  => $itemId,
                'type'     => 'masuk',
                'qty'      => $qty,
                'notes'    => 'Pembelian awal',
                'user_id'  => $this->userId(),
                'created_at'=> date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->logActivity('inventaris', 'dibuat', $itemId, null, [
                'code' => $code, 'name' => $name, 'qty' => $qty,
            ], $this->propertyId());

            return $this->success('Inventaris berhasil ditambahkan.', ['id' => $itemId]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyimpan inventaris: ' . $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $row = $this->db->table('inventory_items')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        $rooms = $this->db->table('rooms')
            ->where('property_id', $this->propertyId())
            ->orderBy('room_number', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/inventory/form', ['row' => $row, 'rooms' => $rooms]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('inventory_items')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        $qty = (float) $this->request->getPost('quantity');
        if ($qty < 0) {
            return $this->validationError(['quantity' => 'Kuantitas tidak boleh negatif.']);
        }

        $this->db->table('inventory_items')->where('id', $id)->update([
            'room_id'        => (int) $this->request->getPost('room_id'),
            'code'           => trim((string) $this->request->getPost('code')),
            'name'           => trim((string) $this->request->getPost('name')),
            'category'       => (string) $this->request->getPost('category'),
            'quantity'       => $qty,
            'unit'           => trim((string) $this->request->getPost('unit')),
            'condition'      => (string) $this->request->getPost('condition'),
            'purchase_date'  => $this->request->getPost('purchase_date') ?: null,
            'purchase_price' => (float) $this->request->getPost('purchase_price'),
            'min_stock'      => (float) $this->request->getPost('min_stock'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('inventaris', 'diubah', $id, null, null, $row['property_id']);

        return $this->success('Inventaris diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('inventory_items')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        $this->db->table('inventory_movements')->where('item_id', $id)->delete();
        $this->db->table('inventory_items')->where('id', $id)->delete();

        $this->logActivity('inventaris', 'dihapus', $id, $row, null, $row['property_id']);

        return $this->success('Inventaris dihapus.');
    }

    public function move(int $id)
    {
        $row = $this->db->table('inventory_items')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        $toRoom = (int) $this->request->getPost('to_room_id');
        $qty    = (float) $this->request->getPost('qty');
        $notes  = trim((string) $this->request->getPost('notes'));

        if ($toRoom <= 0) {
            return $this->validationError(['to_room_id' => 'Kamar tujuan wajib dipilih.']);
        }
        if ($qty <= 0 || $qty > (float) $row['quantity']) {
            return $this->validationError(['qty' => 'Kuantitas pindah tidak valid.']);
        }

        $toRoomRow = $this->db->table('rooms')->where('id', $toRoom)->get()->getRowArray();
        if (! $toRoomRow || $toRoomRow['property_id'] !== $row['property_id']) {
            return $this->error('Kamar tujuan tidak valid atau milik properti lain.', null, 400);
        }

        $this->db->transBegin();
        try {
            $this->db->table('inventory_items')->where('id', $id)->update([
                'room_id'    => $toRoom,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('inventory_movements')->insert([
                'item_id'     => $id,
                'type'        => 'pindah',
                'qty'         => $qty,
                'from_room_id'=> $row['room_id'],
                'to_room_id'  => $toRoom,
                'notes'       => $notes,
                'user_id'     => $this->userId(),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->logActivity('inventaris', 'pindah', $id, null, [
                'dari' => $row['room_id'], 'ke' => $toRoom, 'qty' => $qty,
            ], $row['property_id']);

            return $this->success('Barang dipindahkan kamar.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal memindahkan barang: ' . $e->getMessage());
        }
    }

    public function adjust(int $id)
    {
        $row = $this->db->table('inventory_items')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Inventaris tidak ditemukan atau akses ditolak.', null, 404);
        }

        $type   = (string) $this->request->getPost('type'); // masuk/keluar/rusak/hapus
        $qty    = (float) $this->request->getPost('qty');
        $notes  = trim((string) $this->request->getPost('notes'));

        if (! in_array($type, ['masuk', 'keluar', 'rusak', 'hapus'], true)) {
            return $this->validationError(['type' => 'Tipe mutasi tidak valid.']);
        }
        if ($qty <= 0) {
            return $this->validationError(['qty' => 'Kuantitas harus lebih dari nol.']);
        }

        $newQty = (float) $row['quantity'];
        if ($type === 'masuk') {
            $newQty += $qty;
        } elseif ($type === 'keluar') {
            if ($qty > $newQty) {
                return $this->validationError(['qty' => 'Kuantitas keluar melebihi stok.']);
            }
            $newQty -= $qty;
        } elseif ($type === 'rusak') {
            if ($qty > $newQty) {
                return $this->validationError(['qty' => 'Kuantitas rusak melebihi stok.']);
            }
            $newQty -= $qty;
        } elseif ($type === 'hapus') {
            $newQty = 0;
        }

        $this->db->transBegin();
        try {
            $this->db->table('inventory_items')->where('id', $id)->update([
                'quantity'   => $newQty,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('inventory_movements')->insert([
                'item_id'  => $id,
                'type'     => $type,
                'qty'      => $qty,
                'notes'    => $notes,
                'user_id'  => $this->userId(),
                'created_at'=> date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->logActivity('inventaris', 'adjust_' . $type, $id, null, [
                'qty_lama' => (float) $row['quantity'], 'qty_baru' => $newQty,
            ], $row['property_id']);

            return $this->success("Stok diupdate menjadi $newQty.");
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyesuaikan stok: ' . $e->getMessage());
        }
    }

    public function import()
    {
        // Impor CSV sederhana (placeholder untuk impor massal)
        return $this->error('Impor CSV tersedia melalui CLI/Admin. Fitur web belum diimplementasikan.', null, 501);
    }
}
