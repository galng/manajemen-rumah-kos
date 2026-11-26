<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

/**
 * Pengeluaran operasional per properti.
 */
class Expense extends BaseController
{
    public function index()
    {
        return view('manager/expenses/index', ['title' => 'Pengeluaran']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('expenses e')
            ->select('e.*, ec.name AS category_name')
            ->join('expense_categories ec', 'ec.id = e.category_id')
            ->where('e.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Pengeluaran tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/expenses/show', [
            'title' => 'Pengeluaran ' . esc($row['description']),
            'row'   => $row,
        ]);
    }

    public function create()
    {
        $categories = $this->db->table('expense_categories')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('manager/expenses/form', ['row' => null, 'categories' => $categories]);
    }

    public function store()
    {
        $errors = [];
        $categoryId = (int) $this->request->getPost('category_id');
        $date       = $this->request->getPost('expense_date');
        $amount     = (float) $this->request->getPost('amount');
        $description= trim((string) $this->request->getPost('description'));

        if ($categoryId <= 0) {
            $errors['category_id'] = 'Kategori wajib dipilih.';
        }
        if ($date === '') {
            $errors['expense_date'] = 'Tanggal wajib diisi.';
        }
        if ($amount <= 0) {
            $errors['amount'] = 'Nominal harus lebih dari nol.';
        }
        if ($description === '') {
            $errors['description'] = 'Deskripsi wajib diisi.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $receipt = null;
        if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['receipt_file'], 'expenses', 'receipt');
            if ($err !== null) {
                return $this->validationError(['receipt_file' => $err]);
            }
            $receipt = $name;
        }

        $this->db->transBegin();
        try {
            $this->db->table('expenses')->insert([
                'property_id'  => $this->propertyId(),
                'category_id'  => $categoryId,
                'expense_date' => $date,
                'description'  => $description,
                'vendor'       => trim((string) $this->request->getPost('vendor')) ?: null,
                'amount'       => $amount,
                'receipt_file' => $receipt,
                'recorded_by'  => $this->userId(),
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
            $this->db->transCommit();

            $this->logActivity('pengeluaran', 'dibuat', null, null, [
                'category' => $categoryId, 'amount' => $amount, 'date' => $date,
            ], $this->propertyId());

            return $this->success('Pengeluaran berhasil dicatat.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal mencatat pengeluaran: ' . $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $row = $this->db->table('expenses')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Pengeluaran tidak ditemukan atau akses ditolak.', null, 404);
        }

        $categories = $this->db->table('expense_categories')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('manager/expenses/form', ['row' => $row, 'categories' => $categories]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('expenses')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Pengeluaran tidak ditemukan atau akses ditolak.', null, 404);
        }

        $amount = (float) $this->request->getPost('amount');
        if ($amount <= 0) {
            return $this->validationError(['amount' => 'Nominal harus lebih dari nol.']);
        }

        $receipt = $row['receipt_file'];
        if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['receipt_file'], 'expenses', 'receipt');
            if ($err !== null) {
                return $this->validationError(['receipt_file' => $err]);
            }
            $receipt = $name;
        }

        $this->db->table('expenses')->where('id', $id)->update([
            'category_id'  => (int) $this->request->getPost('category_id'),
            'expense_date' => $this->request->getPost('expense_date'),
            'description'  => trim((string) $this->request->getPost('description')),
            'vendor'       => trim((string) $this->request->getPost('vendor')) ?: null,
            'amount'       => $amount,
            'receipt_file' => $receipt,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('pengeluaran', 'diubah', $id, null, null, $row['property_id']);

        return $this->success('Pengeluaran diperbarui.');
    }

    public function delete(int $id)
    {
        $row = $this->db->table('expenses')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Pengeluaran tidak ditemukan atau akses ditolak.', null, 404);
        }

        $this->db->table('expenses')->where('id', $id)->delete();

        $this->logActivity('pengeluaran', 'dihapus', $id, $row, null, $row['property_id']);

        return $this->success('Pengeluaran dihapus.');
    }
}
