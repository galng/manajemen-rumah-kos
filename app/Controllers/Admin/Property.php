<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

class Property extends BaseController
{
    public function index()
    {
        return view('admin/properties/index', ['title' => 'Properti']);
    }

    public function create()
    {
        return view('admin/properties/form', ['row' => null]);
    }

    public function store()
    {
        $data = $this->fetchData();
        $errors = $this->validatePropertyData($data);

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $data['created_at'] = $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('properties')->insert($data);
        $id = (int) $this->db->insertID();

        $this->logActivity('properti', 'properti_dibuat', $id, null, $data);

        return $this->success('Properti berhasil ditambahkan.', ['redirect' => '/admin/properties/' . $id]);
    }

    public function show(int $id)
    {
        $row = $this->db->table('properties')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return view('errors/404');
        }

        $db = $this->db;
        $row['room_count']   = (int) $db->table('rooms')->where('property_id', $id)->countAllResults();
        $row['filled']       = (int) $db->table('rooms')->where('property_id', $id)->where('status', 'terisi')->countAllResults();
        $row['tenant_count'] = (int) $db->table('tenants')->where('property_id', $id)->where('status', 'aktif')->countAllResults();
        $row['type_count']   = (int) $db->table('room_types')->where('property_id', $id)->countAllResults();

        $row['room_types'] = $db->table('room_types')
            ->select('room_types.*, (SELECT COUNT(*) FROM rooms WHERE room_type_id = room_types.id) AS room_count')
            ->where('property_id', $id)->get()->getResultArray();

        $row['managers'] = $db->table('property_managers')
            ->select('users.id, users.name, users.email')
            ->join('users', 'users.id = property_managers.user_id')
            ->where('property_managers.property_id', $id)
            ->get()->getResultArray();

        return view('admin/properties/show', ['title' => $row['name'], 'row' => $row]);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('properties')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Properti tidak ditemukan.', null, 404);
        }

        return view('admin/properties/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('properties')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Properti tidak ditemukan.', null, 404);
        }

        $data = $this->fetchData();
        unset($data['created_at']);
        $errors = $this->validatePropertyData($data, $id);

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('properties')->where('id', $id)->update($data);

        $this->logActivity('properti', 'properti_diubah', $id, $row, $data);

        return $this->success('Properti berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('properties')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Properti tidak ditemukan.', null, 404);
        }

        $rooms = (int) $this->db->table('rooms')->where('property_id', $id)->countAllResults();
        if ($rooms > 0) {
            return $this->error('Properti memiliki ' . $rooms . ' kamar. Nonaktifkan saja agar riwayat terjaga.');
        }

        $this->db->table('properties')->where('id', $id)->delete();
        $this->logActivity('properti', 'properti_dihapus', $id, $row);

        return $this->success('Properti dihapus.');
    }

    // ------------------------------------------------------------------

    private function fetchData(): array
    {
        $post = $this->request->getPost();

        return [
            'code'            => strtoupper(trim((string) ($post['code'] ?? ''))),
            'name'            => trim((string) ($post['name'] ?? '')),
            'address'         => trim((string) ($post['address'] ?? '')),
            'city'            => trim((string) ($post['city'] ?? '')),
            'province'        => trim((string) ($post['province'] ?? '')),
            'phone'           => trim((string) ($post['phone'] ?? '')),
            'total_floors'    => max(1, (int) ($post['total_floors'] ?? 1)),
            'invoice_due_day' => min(28, max(1, (int) ($post['invoice_due_day'] ?? 5))),
            'late_fee_type'   => in_array($post['late_fee_type'] ?? 'none', ['none', 'flat', 'percent'], true) ? $post['late_fee_type'] : 'none',
            'late_fee_value'  => max(0, (float) ($post['late_fee_value'] ?? 0)),
            'bank_info'       => trim((string) ($post['bank_info'] ?? '')),
            'rules'           => trim((string) ($post['rules'] ?? '')),
            'is_active'       => ! empty($post['is_active']) ? 1 : 0,
        ];
    }

    private function validatePropertyData(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if ($data['code'] === '') {
            $errors['code'] = 'Kode properti wajib diisi.';
        } elseif (strlen($data['code']) > 20) {
            $errors['code'] = 'Kode maksimal 20 karakter.';
        } else {
            $q = $this->db->table('properties')->where('code', $data['code']);
            if ($excludeId !== null) {
                $q->where('id !=', $excludeId);
            }
            if ($q->countAllResults() > 0) {
                $errors['code'] = 'Kode sudah dipakai properti lain.';
            }
        }

        if ($data['name'] === '') {
            $errors['name'] = 'Nama properti wajib diisi.';
        }

        return $errors;
    }
}
