<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;

/**
 * Profil penghuni: ubah data & kata sandi.
 */
class Profile extends BaseController
{
    protected function tenant(): array
    {
        $row = $this->db->table('tenants')
            ->where('user_id', (int) $this->userId())
            ->where('deleted_at', null)
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: [];
    }

    public function index()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $user = $this->db->table('users')->where('id', (int) $this->userId())->get()->getRowArray();

        return view('tenant/profile/index', [
            'title' => 'Profil',
            'tenant'=> $tenant,
            'user'  => $user,
        ]);
    }

    public function save()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $errors = [];
        $fullName = trim((string) $this->request->getPost('full_name'));
        $phone = trim((string) $this->request->getPost('phone'));
        $email = trim((string) $this->request->getPost('email'));

        if ($fullName === '') {
            $errors['full_name'] = 'Nama lengkap wajib diisi.';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();
        try {
            $this->db->table('tenants')->where('id', (int) $tenant['id'])->update([
                'full_name' => $fullName,
                'phone'     => $phone,
                'email'     => $email ?: null,
                'updated_at'=> date('Y-m-d H:i:s'),
            ]);

            if ($tenant['user_id']) {
                $this->db->table('users')->where('id', (int) $tenant['user_id'])->update([
                    'name'     => $fullName,
                    'phone'    => $phone,
                    'email'    => $email ?: null,
                    'updated_at'=> date('Y-m-d H:i:s'),
                ]);
            }

            $this->db->transCommit();

            $this->logActivity('profil', 'diubah', (int) $tenant['id'], null, [
                'full_name' => $fullName, 'phone' => $phone, 'email' => $email,
            ], (int) $tenant['property_id']);

            return $this->success('Profil diperbarui.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal memperbarui profil: ' . $e->getMessage());
        }
    }

    public function password()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $current = (string) $this->request->getPost('current_password');
        $pass = (string) $this->request->getPost('password');
        $pass2 = (string) $this->request->getPost('password_confirm');

        $user = $this->db->table('users')->where('id', (int) $this->userId())->get()->getRowArray();
        if (! $user || ! password_verify($current, $user['password_hash'] ?? '')) {
            return $this->validationError(['current_password' => 'Kata sandi saat ini salah.']);
        }
        if (strlen($pass) < 8) {
            return $this->validationError(['password' => 'Kata sandi baru minimal 8 karakter.']);
        }
        if ($pass !== $pass2) {
            return $this->validationError(['password_confirm' => 'Konfirmasi tidak cocok.']);
        }

        $this->db->table('users')->where('id', (int) $this->userId())->update([
            'password_hash' => password_hash($pass, PASSWORD_ARGON2ID),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('profil', 'ganti_sandi', (int) $this->userId(), null, null, (int) $tenant['property_id']);

        return $this->success('Kata sandi berhasil diubah.');
    }
}
