<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Lisensi aplikasi: status instalasi, aktivasi kunci, dan penerbitan
 * kode lisensi untuk pembeli berbayar (lihat docs/LISENSI.md).
 */
class License extends BaseController
{
    public function index()
    {
        $license = service('license');
        $status  = $license->status();

        return view('admin/licenses', [
            'title'      => 'Lisensi Aplikasi',
            'status'     => $status,
            'reasonText' => $license->reasonText($status['reason']),
            'rows'       => $this->db->table('licenses')->orderBy('id', 'DESC')->get()->getResultArray(),
            'contact'    => config(\Config\License::class)->contact,
        ]);
    }

    /** Aktifkan kunci pada instalasi ini. */
    public function activate()
    {
        $key = trim((string) $this->request->getPost('license_key'));

        if ($key === '') {
            return $this->validationError(['license_key' => 'Kode lisensi wajib diisi.']);
        }

        $result = service('license')->activate($key, $this->userId());

        if (! $result['ok']) {
            return $this->validationError(['license_key' => $result['message']]);
        }

        $this->logActivity('lisensi', 'lisensi_diaktifkan', (int) ($result['row']['id'] ?? 0), null, [
            'license_key' => $result['row']['license_key'] ?? null,
        ]);

        session()->setFlashdata('success', $result['message']);

        return $this->success($result['message'], ['redirect' => site_url('admin/licenses')]);
    }

    /** Terbitkan kunci baru (setelah pembayaran diterima). */
    public function store()
    {
        $post   = $this->request->getPost();
        $name   = trim((string) ($post['customer_name'] ?? ''));
        $email  = trim((string) ($post['customer_email'] ?? ''));
        $days   = (int) ($post['days'] ?? 0);
        $notes  = trim((string) ($post['notes'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['customer_name'] = 'Nama pelanggan wajib diisi.';
        } elseif (mb_strlen($name) > 120) {
            $errors['customer_name'] = 'Nama pelanggan maksimal 120 karakter.';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['customer_email'] = 'Format email tidak valid.';
        }
        if ($days < 0 || $days > 200000) {
            $errors['days'] = 'Masa berlaku 0 (selamanya) atau 1–200000 hari.';
        }
        if (mb_strlen($notes) > 255) {
            $errors['notes'] = 'Catatan maksimal 255 karakter.';
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $result = service('license')->issue($name, $email, $days, $notes, $this->userId());

        if (! $result['ok']) {
            return $this->error($result['message']);
        }

        $this->logActivity('lisensi', 'lisensi_diterbitkan', (int) ($result['row']['id'] ?? 0), null, [
            'customer_name' => $name,
            'customer_email' => $email ?: null,
            'days'          => $days,
            'license_key'   => $result['key'],
        ]);

        session()->setFlashdata('success', $result['message'] . ' Kode: ' . $result['key']);

        return $this->success($result['message'], ['redirect' => site_url('admin/licenses')]);
    }

    /** Formulir ubah data lisensi (pelanggan, masa berlaku, catatan). */
    public function edit(int $id)
    {
        $row = $this->db->table('licenses')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return view('errors/404');
        }

        return view('admin/licenses/edit', [
            'title' => 'Ubah Lisensi',
            'row'   => $row,
        ]);
    }

    public function update(int $id)
    {
        $row = $this->db->table('licenses')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Lisensi tidak ditemukan.', null, 404);
        }

        $post  = $this->request->getPost();
        $name  = trim((string) ($post['customer_name'] ?? ''));
        $email = trim((string) ($post['customer_email'] ?? ''));
        $notes = trim((string) ($post['notes'] ?? ''));
        $exp   = trim((string) ($post['expires_at'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['customer_name'] = 'Nama pelanggan wajib diisi.';
        } elseif (mb_strlen($name) > 120) {
            $errors['customer_name'] = 'Nama pelanggan maksimal 120 karakter.';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['customer_email'] = 'Format email tidak valid.';
        }
        if (mb_strlen($notes) > 255) {
            $errors['notes'] = 'Catatan maksimal 255 karakter.';
        }

        $expiresAt = null;
        if ($exp !== '') {
            $ts = strtotime($exp);
            if ($ts === false) {
                $errors['expires_at'] = 'Format tanggal tidak dikenali.';
            } else {
                $expiresAt = date('Y-m-d H:i:s', $ts);
            }
        }
        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $new = [
            'customer_name'  => $name,
            'customer_email' => $email ?: null,
            'notes'          => $notes ?: null,
            'expires_at'     => $expiresAt,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        $this->db->table('licenses')->where('id', $id)->update($new);

        $this->logActivity('lisensi', 'lisensi_diubah', $id, [
            'customer_name'  => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'notes'          => $row['notes'],
            'expires_at'     => $row['expires_at'],
        ], $new);

        session()->setFlashdata('success', 'Data lisensi diperbarui.');

        return $this->success('Data lisensi diperbarui.', ['redirect' => site_url('admin/licenses')]);
    }

    /** Cabut lisensi — aplikasi pengguna terkunci kembali. */
    public function revoke(int $id)
    {
        $row = $this->db->table('licenses')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Lisensi tidak ditemukan.', null, 404);
        }

        if ($row['status'] === \App\Libraries\LicenseService::STATUS_REVOKED) {
            return $this->error('Lisensi sudah dicabut sebelumnya.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('licenses')->where('id', $id)->update([
            'status'     => \App\Libraries\LicenseService::STATUS_REVOKED,
            'revoked_at' => $now,
            'updated_at' => $now,
        ]);

        $this->logActivity('lisensi', 'lisensi_dicabut', $id, ['status' => $row['status']], [
            'status'     => \App\Libraries\LicenseService::STATUS_REVOKED,
            'revoked_at' => $now,
        ]);

        session()->setFlashdata('success', 'Lisensi dicabut. Pengguna terkait tidak dapat memakai aplikasi lagi.');

        return $this->success('Lisensi dicabut.', ['redirect' => site_url('admin/licenses')]);
    }

    /** Hapus permanen catatan lisensi. */
    public function delete(int $id)
    {
        $row = $this->db->table('licenses')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return $this->error('Lisensi tidak ditemukan.', null, 404);
        }

        $this->db->table('licenses')->where('id', $id)->delete();

        $this->logActivity('lisensi', 'lisensi_dihapus', $id, [
            'license_key'   => $row['license_key'],
            'customer_name' => $row['customer_name'],
            'status'        => $row['status'],
        ]);

        session()->setFlashdata('success', 'Catatan lisensi dihapus.');

        return $this->success('Catatan lisensi dihapus.', ['redirect' => site_url('admin/licenses')]);
    }
}
