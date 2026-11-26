<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Fasilitas kamar & umum.
 */
class Facility extends BaseController
{
    public function index()
    {
        return view('manager/facilities/index', ['title' => 'Fasilitas']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('facilities')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Fasilitas tidak ditemukan.', null, 404);
        }

        return view('manager/facilities/show', [
            'title' => 'Fasilitas ' . esc($row['name']),
            'row'   => $row,
        ]);
    }

    public function create()
    {
        return view('manager/facilities/form', ['row' => null]);
    }

    public function store()
    {
        $errors = [];
        $name = trim((string) $this->request->getPost('name'));
        $cat  = (string) $this->request->getPost('category');

        if ($name === '') {
            $errors['name'] = 'Nama fasilitas wajib diisi.';
        }
        if (! in_array($cat, ['kamar', 'umum'], true)) {
            $errors['category'] = 'Kategori tidak valid.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();
        try {
            $this->db->table('facilities')->insert([
                'name'       => $name,
                'category'   => $cat,
                'icon'       => trim((string) $this->request->getPost('icon')) ?: null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->transCommit();

            $this->logActivity('fasilitas', 'dibuat', null, null, [
                'name' => $name, 'category' => $cat,
            ], null);

            return $this->success('Fasilitas berhasil ditambahkan.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyimpan fasilitas: ' . $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $row = $this->db->table('facilities')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Fasilitas tidak ditemukan.', null, 404);
        }

        return view('manager/facilities/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('facilities')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Fasilitas tidak ditemukan.', null, 404);
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->validationError(['name' => 'Nama fasilitas wajib diisi.']);
        }

        $this->db->table('facilities')->where('id', $id)->update([
            'name'       => $name,
            'category'   => (string) $this->request->getPost('category'),
            'icon'       => trim((string) $this->request->getPost('icon')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('fasilitas', 'diubah', $id, null, null, null);

        return $this->success('Fasilitas diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('facilities')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Fasilitas tidak ditemukan.', null, 404);
        }

        $this->db->table('facilities')->where('id', $id)->delete();

        $this->logActivity('fasilitas', 'dihapus', $id, $row, null, null);

        return $this->success('Fasilitas dihapus.');
    }
}
