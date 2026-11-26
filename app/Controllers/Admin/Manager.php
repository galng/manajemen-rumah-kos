<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Manager extends BaseController
{
    public function index()
    {
        $properties = $this->db->table('properties')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('admin/managers/index', [
            'title'      => 'Akun Pengelola',
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        return view('admin/managers/form', [
            'row'        => null,
            'properties' => $this->db->table('properties')->orderBy('name', 'ASC')->get()->getResultArray(),
            'assigned'   => [],
        ]);
    }

    public function store()
    {
        $post = $this->request->getPost();

        $errors = [];
        $name  = trim((string) ($post['name'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $pass  = (string) ($post['password'] ?? '');

        if ($name === '') {
            $errors['name'] = 'Nama wajib diisi.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } elseif ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
        if (strlen($pass) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();

        $this->db->table('users')->insert([
            'name'               => $name,
            'email'              => $email,
            'phone'              => trim((string) ($post['phone'] ?? '')),
            'password_hash'      => password_hash($pass, PASSWORD_ARGON2ID),
            'role'               => 'pengelola',
            'is_active'          => ! empty($post['is_active']) ? 1 : 0,
            'must_change_password' => 1,
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);
        $userId = (int) $this->db->insertID();

        $propertyIds = array_map('intval', (array) $this->request->getPost('property_ids'));
        foreach ($propertyIds as $pid) {
            if ($pid > 0) {
                $this->db->table('property_managers')->insert([
                    'property_id' => $pid,
                    'user_id'     => $userId,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $this->db->transCommit();

        $this->logActivity('pengelola', 'pengelola_dibuat', $userId, null, ['email' => $email, 'properties' => $propertyIds]);

        return $this->success('Akun pengelola dibuat. Kata sandi awal: ' . $pass, ['redirect' => '/admin/managers']);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('users')->where('id', $id)->where('role', 'pengelola')->get()->getRowArray();
        if (! $row) {
            return $this->error('Pengelola tidak ditemukan.', null, 404);
        }

        $assigned = array_map(
            static fn ($r) => (int) $r['property_id'],
            $this->db->table('property_managers')->where('user_id', $id)->get()->getResultArray()
        );

        return view('admin/managers/form', [
            'row'        => $row,
            'properties' => $this->db->table('properties')->orderBy('name', 'ASC')->get()->getResultArray(),
            'assigned'   => $assigned,
        ]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('users')->where('id', $id)->where('role', 'pengelola')->get()->getRowArray();
        if (! $row) {
            return $this->error('Pengelola tidak ditemukan.', null, 404);
        }

        $post = $this->request->getPost();
        $errors = [];
        $name  = trim((string) ($post['name'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));

        if ($name === '') {
            $errors['name'] = 'Nama wajib diisi.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } else {
            $dup = $this->db->table('users')->where('email', $email)->where('id !=', $id)->countAllResults();
            if ($dup > 0) {
                $errors['email'] = 'Email sudah dipakai akun lain.';
            }
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();

        $this->db->table('users')->where('id', $id)->update([
            'name'        => $name,
            'email'       => $email,
            'phone'       => trim((string) ($post['phone'] ?? '')),
            'is_active'   => ! empty($post['is_active']) ? 1 : 0,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Sinkronkan penugasan properti
        $this->db->table('property_managers')->where('user_id', $id)->delete();
        foreach (array_map('intval', (array) $this->request->getPost('property_ids')) as $pid) {
            if ($pid > 0) {
                $this->db->table('property_managers')->insert([
                    'property_id' => $pid,
                    'user_id'     => $id,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $this->db->transCommit();

        $this->logActivity('pengelola', 'pengelola_diubah', $id, ['email' => $row['email']], ['email' => $email]);

        return $this->success('Akun pengelola diperbarui.', ['redirect' => '/admin/managers']);
    }

    public function delete(int $id)
    {
        $row = $this->db->table('users')->where('id', $id)->where('role', 'pengelola')->get()->getRowArray();
        if (! $row) {
            return $this->error('Pengelola tidak ditemukan.', null, 404);
        }

        // Nonaktifkan, jangan hapus, agar jejak audit tetap ada.
        $this->db->table('users')->where('id', $id)->update([
            'is_active'  => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('pengelola', 'pengelola_dinonaktifkan', $id, ['email' => $row['email']]);

        return $this->success('Akun pengelola dinonaktifkan.');
    }

    /** Reset kata sandi oleh admin. */
    public function password(int $id)
    {
        $row = $this->db->table('users')->where('id', $id)->where('role', 'pengelola')->get()->getRowArray();
        if (! $row) {
            return $this->error('Pengelola tidak ditemukan.', null, 404);
        }

        $pass = (string) $this->request->getPost('password');
        if (strlen($pass) < 8) {
            return $this->validationError(['password' => 'Kata sandi minimal 8 karakter.']);
        }

        $this->db->table('users')->where('id', $id)->update([
            'password_hash'        => password_hash($pass, PASSWORD_ARGON2ID),
            'must_change_password' => 1,
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('pengelola', 'sandi_direset', $id);

        return $this->success('Kata sandi direset. Kata sandi baru: ' . $pass);
    }

    /** Penugasan cepat properti. */
    public function assign(int $id)
    {
        $row = $this->db->table('users')->where('id', $id)->where('role', 'pengelola')->get()->getRowArray();
        if (! $row) {
            return $this->error('Pengelola tidak ditemukan.', null, 404);
        }

        $this->db->transBegin();
        $this->db->table('property_managers')->where('user_id', $id)->delete();

        foreach (array_map('intval', (array) $this->request->getPost('property_ids')) as $pid) {
            if ($pid > 0) {
                $this->db->table('property_managers')->insert([
                    'property_id' => $pid,
                    'user_id'     => $id,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            }
        }
        $this->db->transCommit();

        $this->logActivity('pengelola', 'penugasan_properti', $id);

        return $this->success('Penugasan properti diperbarui.');
    }
}
