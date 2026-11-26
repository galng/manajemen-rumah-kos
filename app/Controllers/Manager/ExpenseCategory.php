<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

/**
 * Kategori pengeluaran (master data, lintas properti).
 *
 * Pola standar CRUD modul:
 *  - index()      → halaman daftar (DataTables server-side)
 *  - store()      → simpan data baru (AJAX POST)
 *  - edit($id)    → muat form ke modal (HTML fragment)
 *  - update($id)  → simpan perubahan (AJAX)
 *  - delete($id)  → hapus (AJAX, via tombol .action-post)
 */
class ExpenseCategory extends BaseController
{
    public function index()
    {
        return view('manager/expense_categories/index', [
            'title' => 'Kategori Pengeluaran',
        ]);
    }

    public function store()
    {
        $name = trim((string) $this->request->getPost('name'));

        if ($name === '') {
            return $this->validationError(['name' => 'Nama kategori wajib diisi.']);
        }

        $exists = $this->db->table('expense_categories')->where('name', $name)->countAllResults();
        if ($exists > 0) {
            return $this->validationError(['name' => 'Kategori sudah ada.']);
        }

        $this->db->table('expense_categories')->insert([
            'name'       => $name,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();

        $this->logActivity('pengeluaran', 'kategori_dibuat', $id, null, ['name' => $name]);

        return $this->success('Kategori pengeluaran ditambahkan.');
    }

    public function edit(int $id)
    {
        $row = $this->db->table('expense_categories')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Kategori tidak ditemukan.', null, 404);
        }

        return view('manager/expense_categories/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('expense_categories')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Kategori tidak ditemukan.', null, 404);
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->validationError(['name' => 'Nama kategori wajib diisi.']);
        }

        $dup = $this->db->table('expense_categories')->where('name', $name)->where('id !=', $id)->countAllResults();
        if ($dup > 0) {
            return $this->validationError(['name' => 'Kategori sudah ada.']);
        }

        $this->db->table('expense_categories')->where('id', $id)->update([
            'name'       => $name,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('pengeluaran', 'kategori_diubah', $id, ['name' => $row['name']], ['name' => $name]);

        return $this->success('Kategori pengeluaran diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('expense_categories')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->error('Kategori tidak ditemukan.', null, 404);
        }

        $used = $this->db->table('expenses')->where('category_id', $id)->countAllResults();
        if ($used > 0) {
            return $this->error('Kategori masih dipakai oleh ' . $used . ' data pengeluaran.');
        }

        $this->db->table('expense_categories')->where('id', $id)->delete();
        $this->logActivity('pengeluaran', 'kategori_dihapus', $id, ['name' => $row['name']]);

        return $this->success('Kategori pengeluaran dihapus.');
    }
}
