<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

/**
 * Penghuni: daftar, tambah, ubah, hapus, detail, buat akun portal, upload KTP.
 * NIK validasi 16 digit, uniq per properti.
 */
class Tenant extends BaseController
{
    private const GENDERS = ['laki-laki', 'perempuan'];
    private const STATUSES = ['calon', 'aktif', 'nonaktif'];

    public function index()
    {
        return view('manager/tenants/index', ['title' => 'Penghuni']);
    }

    public function create()
    {
        return view('manager/tenants/form', ['row' => null]);
    }

    public function store()
    {
        $errors = $this->validateTenant($this->request->getPost(), null);
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $idCard = null;
        if (isset($_FILES['id_card_photo']) && $_FILES['id_card_photo']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['id_card_photo'], 'tenants', 'ktp');
            if ($err !== null) {
                return $this->validationError(['id_card_photo' => $err]);
            }
            $idCard = $name;
        }

        $createAccount = (bool) $this->request->getPost('create_account');
        $userId = null;
        if ($createAccount) {
            $email = strtolower(trim((string) $this->request->getPost('portal_email')));
            $password = (string) $this->request->getPost('portal_password');
            if ($email === '' || $password === '') {
                return $this->validationError([
                    'portal_email'    => $email === '' ? 'Email portal wajib diisi.' : null,
                    'portal_password' => $password === '' ? 'Kata sandi portal wajib diisi.' : null,
                ]);
            }
            if (strlen($password) < 8) {
                return $this->validationError(['portal_password' => 'Kata sandi minimal 8 karakter.']);
            }
            $exists = $this->db->table('users')->where('email', $email)->get()->getRow();
            if ($exists) {
                return $this->validationError(['portal_email' => 'Email sudah terdaftar.']);
            }
            $userId = (int) $this->db->table('users')->insertGetId([
                'name'          => trim((string) $this->request->getPost('full_name')),
                'email'         => $email,
                'phone'         => trim((string) $this->request->getPost('phone')),
                'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
                'role'          => 'penghuni',
                'is_active'     => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        $data = [
            'user_id'               => $userId,
            'property_id'           => $this->propertyId(),
            'full_name'             => trim((string) $this->request->getPost('full_name')),
            'nik'                   => trim((string) $this->request->getPost('nik')),
            'gender'                => (string) $this->request->getPost('gender'),
            'birth_date'            => $this->request->getPost('birth_date') ?: null,
            'phone'                 => trim((string) $this->request->getPost('phone')),
            'email'                 => trim((string) $this->request->getPost('email')) ?: null,
            'occupation'            => trim((string) $this->request->getPost('occupation')) ?: null,
            'institution'           => trim((string) $this->request->getPost('institution')) ?: null,
            'origin_address'        => trim((string) $this->request->getPost('origin_address')) ?: null,
            'emergency_name'        => trim((string) $this->request->getPost('emergency_name')) ?: null,
            'emergency_phone'       => trim((string) $this->request->getPost('emergency_phone')) ?: null,
            'emergency_relation'    => trim((string) $this->request->getPost('emergency_relation')) ?: null,
            'id_card_photo'         => $idCard,
            'status'                => (string) $this->request->getPost('status'),
        ];

        $this->db->transBegin();
        try {
            $this->db->table('tenants')->insert($data);
            $tenantId = (int) $this->db->insertID();
            $this->db->transCommit();

            $this->logActivity('penghuni', 'dibuat', $tenantId, null, $data, (int) $data['property_id']);

            return $this->success('Penghuni berhasil ditambahkan.', ['id' => $tenantId]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal menyimpan penghuni: ' . $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        $contract = $this->db->table('contracts c')
            ->select('c.contract_number, c.status, c.start_date, c.end_date, c.rent_amount, c.deposit_amount,
                r.room_number')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->where('c.tenant_id', $id)
            ->whereIn('c.status', ['aktif', 'draft'])
            ->where('c.deleted_at', null)
            ->orderBy('c.created_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $user = null;
        if ($row['user_id']) {
            $user = $this->db->table('users')->where('id', $row['user_id'])->get()->getRowArray();
        }

        return view('manager/tenants/show', [
            'title'    => 'Penghuni ' . esc($row['full_name']),
            'row'      => $row,
            'contract' => $contract,
            'user'     => $user,
        ]);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/tenants/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        $errors = $this->validateTenant($this->request->getPost(), $id);
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $old = [
            'full_name' => $row['full_name'],
            'nik'       => $row['nik'],
            'phone'     => $row['phone'],
            'status'    => $row['status'],
        ];

        $idCard = $row['id_card_photo'];
        if (isset($_FILES['id_card_photo']) && $_FILES['id_card_photo']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['id_card_photo'], 'tenants', 'ktp');
            if ($err !== null) {
                return $this->validationError(['id_card_photo' => $err]);
            }
            $idCard = $name;
        }

        $data = [
            'full_name'             => trim((string) $this->request->getPost('full_name')),
            'nik'                   => trim((string) $this->request->getPost('nik')),
            'gender'                => (string) $this->request->getPost('gender'),
            'birth_date'            => $this->request->getPost('birth_date') ?: null,
            'phone'                 => trim((string) $this->request->getPost('phone')),
            'email'                 => trim((string) $this->request->getPost('email')) ?: null,
            'occupation'            => trim((string) $this->request->getPost('occupation')) ?: null,
            'institution'           => trim((string) $this->request->getPost('institution')) ?: null,
            'origin_address'        => trim((string) $this->request->getPost('origin_address')) ?: null,
            'emergency_name'        => trim((string) $this->request->getPost('emergency_name')) ?: null,
            'emergency_phone'       => trim((string) $this->request->getPost('emergency_phone')) ?: null,
            'emergency_relation'    => trim((string) $this->request->getPost('emergency_relation')) ?: null,
            'id_card_photo'         => $idCard,
            'status'                => (string) $this->request->getPost('status'),
        ];

        $this->db->transBegin();
        try {
            $this->db->table('tenants')->where('id', $id)->update($data);
            $this->db->transCommit();

            $this->logActivity('penghuni', 'diubah', $id, $old, $data, (int) $row['property_id']);

            return $this->success('Data penghuni diperbarui.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal memperbarui penghuni: ' . $e->getMessage());
        }
    }

    public function delete(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        $hasContract = $this->db->table('contracts')
            ->where('tenant_id', $id)
            ->whereIn('status', ['aktif', 'draft'])
            ->where('deleted_at', null)
            ->countAllResults() > 0;

        if ($hasContract) {
            return $this->error('Penghuni tidak dapat dihapus karena masih memiliki kontrak aktif.');
        }

        $this->db->table('tenants')->where('id', $id)->update([
            'deleted_at'   => date('Y-m-d H:i:s'),
            'status'       => 'nonaktif',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('penghuni', 'dihapus', $id, $row, ['status' => 'nonaktif', 'deleted_at' => date('Y-m-d H:i:s')],
            (int) $row['property_id']);

        return $this->success('Penghuni dinonaktifkan (soft delete).');
    }

    /** Buat akun portal untuk penghuni. */
    public function account(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        if ($email === '' || $password === '') {
            return $this->validationError(['email' => 'Email dan kata sandi wajib diisi.']);
        }
        if (strlen($password) < 8) {
            return $this->validationError(['password' => 'Kata sandi minimal 8 karakter.']);
        }
        $exists = $this->db->table('users')->where('email', $email)->get()->getRow();
        if ($exists) {
            return $this->validationError(['email' => 'Email sudah terdaftar.']);
        }

        $this->db->transBegin();
        try {
            $userId = (int) $this->db->table('users')->insertGetId([
                'name'          => $row['full_name'],
                'email'         => $email,
                'phone'         => $row['phone'],
                'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
                'role'          => 'penghuni',
                'is_active'     => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            $this->db->table('tenants')->where('id', $id)->update(['user_id' => $userId]);
            $this->db->transCommit();

            $this->logActivity('penghuni', 'buat_akun_portal', $id, ['user_id' => null], ['user_id' => $userId],
                (int) $row['property_id']);

            return $this->success('Akun portal berhasil dibuat.', ['user_id' => $userId]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal membuat akun portal: ' . $e->getMessage());
        }
    }

    /** Upload foto KTP. */
    public function photo(int $id)
    {
        $row = $this->db->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Penghuni tidak ditemukan atau akses ditolak.', null, 404);
        }

        if (! isset($_FILES['id_card_photo']) || $_FILES['id_card_photo']['error'] !== UPLOAD_ERR_OK) {
            return $this->validationError(['id_card_photo' => 'Berkas KTP wajib diunggah.']);
        }

        [$name, $err] = (new FileUploader())->upload($_FILES['id_card_photo'], 'tenants', 'ktp');
        if ($err !== null) {
            return $this->validationError(['id_card_photo' => $err]);
        }

        $this->db->table('tenants')->where('id', $id)->update([
            'id_card_photo' => $name,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('penghuni', 'upload_ktp', $id, null, ['id_card_photo' => $name],
            (int) $row['property_id']);

        return $this->success('Foto KTP berhasil diunggah.', ['file' => $name]);
    }

    // ------------------------------------------------------------------
    // Validasi
    // ------------------------------------------------------------------

    private function validateTenant(array $post, ?int $tenantId): array
    {
        $errors = [];
        $fullName = trim((string) ($post['full_name'] ?? ''));
        if ($fullName === '') {
            $errors['full_name'] = 'Nama lengkap wajib diisi.';
        }

        $nik = trim((string) ($post['nik'] ?? ''));
        if ($nik === '') {
            $errors['nik'] = 'NIK wajib diisi.';
        } elseif (! preg_match('/^\d{16}$/', $nik)) {
            $errors['nik'] = 'NIK harus 16 digit angka.';
        } else {
            $q = $this->db->table('tenants')
                ->where('property_id', $this->propertyId())
                ->where('nik', $nik);
            if ($tenantId) {
                $q->where('id !=', $tenantId);
            }
            if ($q->countAllResults() > 0) {
                $errors['nik'] = 'NIK sudah terdaftar di properti ini.';
            }
        }

        $gender = (string) ($post['gender'] ?? '');
        if (! in_array($gender, self::GENDERS, true)) {
            $errors['gender'] = 'Jenis kelamin tidak valid.';
        }

        $status = (string) ($post['status'] ?? '');
        if (! in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Status tidak valid.';
        }

        return $errors;
    }
}
