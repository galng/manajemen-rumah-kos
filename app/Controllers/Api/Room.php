<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class Room extends BaseController
{
    /** Kamar tersedia untuk wizard kontrak: GET /api/rooms/available?property_id=&exclude_contract= */
    public function available()
    {
        $pid = (int) ($this->request->getGet('property_id') ?: $this->propertyId());
        if ($pid <= 0) {
            return $this->success(null, []);
        }

        // Cakupan: pengelola hanya boleh properti miliknya.
        if (! $this->assertProperty(['property_id' => $pid])) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $rooms = $this->db->table('rooms')
            ->select('rooms.id, rooms.room_number, rooms.floor, rooms.price_override, rooms.status, room_types.name AS type_name, room_types.price_monthly, room_types.deposit_default')
            ->join('room_types', 'room_types.id = rooms.room_type_id', 'left')
            ->where('rooms.property_id', $pid)
            ->where('rooms.status', 'tersedia')
            ->orderBy('rooms.floor', 'ASC')
            ->orderBy('rooms.room_number', 'ASC')
            ->get()
            ->getResultArray();

        return $this->success(null, $rooms);
    }

    /** Detail kamar + penghuni & kontrak aktif: GET /api/rooms/{id}/detail */
    public function detail(int $id)
    {
        $room = $this->db->table('rooms')
            ->select('rooms.*, room_types.name AS type_name, room_types.price_monthly, properties.name AS property_name, properties.code AS property_code')
            ->join('room_types', 'room_types.id = rooms.room_type_id', 'left')
            ->join('properties', 'properties.id = rooms.property_id')
            ->where('rooms.id', $id)
            ->get()
            ->getRowArray();

        if (! $room) {
            return $this->error('Kamar tidak ditemukan.', null, 404);
        }
        if (! $this->assertProperty($room)) {
            return $this->error('Akses ditolak.', null, 403);
        }

        $contract = $this->db->table('contracts')
            ->select('contracts.*, tenants.full_name, tenants.phone, tenants.user_id')
            ->join('tenants', 'tenants.id = contracts.tenant_id')
            ->where('contracts.room_id', $id)
            ->where('contracts.status', 'aktif')
            ->get()
            ->getRowArray();

        $nextInvoice = null;
        if ($contract) {
            $nextInvoice = $this->db->table('invoices')
                ->where('contract_id', (int) $contract['id'])
                ->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
                ->orderBy('due_date', 'ASC')
                ->get()
                ->getRowArray();
        }

        return $this->success(null, [
            'room'         => $room,
            'contract'     => $contract,
            'next_invoice' => $nextInvoice,
        ]);
    }
}
