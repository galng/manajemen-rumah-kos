<?php

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

/**
 * Keluhan dari portal penghuni: daftar, buat baru, detail, beri rating.
 */
class Complaint extends BaseController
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

        $complaints = $this->db->table('complaints')
            ->where('tenant_id', (int) $tenant['id'])
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('tenant/complaints/index', [
            'title'       => 'Keluhan',
            'tenant'      => $tenant,
            'complaints'  => $complaints,
        ]);
    }

    public function create()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        return view('tenant/complaints/create', [
            'title' => 'Buat Keluhan',
            'tenant'=> $tenant,
        ]);
    }

    public function store()
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $errors = [];
        $category = (string) $this->request->getPost('category');
        $title = trim((string) $this->request->getPost('title'));
        $description = trim((string) $this->request->getPost('description'));
        $priority = (string) $this->request->getPost('priority');

        if (! in_array($category, ['fasilitas', 'kebersihan', 'keamanan', 'kebisingan', 'lainnya'], true)) {
            $errors['category'] = 'Kategori tidak valid.';
        }
        if ($title === '') {
            $errors['title'] = 'Judul keluhan wajib diisi.';
        }
        if ($description === '') {
            $errors['description'] = 'Deskripsi wajib diisi.';
        }
        if (! in_array($priority, ['rendah', 'sedang', 'tinggi', 'darurat'], true)) {
            $errors['priority'] = 'Prioritas tidak valid.';
        }

        $photo = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            [$name, $err] = (new FileUploader())->upload($_FILES['photo'], 'complaints', 'photo');
            if ($err !== null) {
                return $this->validationError(['photo' => $err]);
            }
            $photo = $name;
        }

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        $this->db->transBegin();
        try {
            $cid = (int) $this->db->table('complaints')->insertGetId([
                'ticket_number' => 'TKT-' . sprintf('%06d', $this->db->table('complaints')->countAllResults(false) + 1),
                'property_id'   => (int) $tenant['property_id'],
                'room_id'       => null,
                'tenant_id'     => (int) $tenant['id'],
                'category'      => $category,
                'title'         => $title,
                'description'   => $description,
                'photo'         => $photo,
                'priority'      => $priority,
                'status'        => 'baru',
                'assigned_to'   => null,
                'rating'        => null,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->notifyProperty((int) $tenant['property_id'], 'Keluhan baru masuk',
                'Keluhan #' . $cid . ': ' . $title . ' dari ' . $tenant['full_name'],
                '/manager/complaints/' . $cid);

            $this->logActivity('keluhan', 'diajukan', $cid, null, [
                'title' => $title, 'category' => $category, 'priority' => $priority,
            ], (int) $tenant['property_id']);

            return $this->success('Keluhan berhasil dikirim. Nomor tiket TKT-' . sprintf('%06d', $cid), [
                'redirect' => '/tenant/complaints/' . $cid,
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal mengirim keluhan: ' . $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $row = $this->db->table('complaints')
            ->where('id', $id)
            ->where('tenant_id', (int) $tenant['id'])
            ->get()
            ->getRowArray();

        if (! $row) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $updates = $this->db->table('complaint_updates cu')
            ->select('cu.*, u.name AS user_name')
            ->join('users u', 'u.id = cu.user_id', 'left')
            ->where('cu.complaint_id', $id)
            ->orderBy('cu.created_at', 'ASC')
            ->get()
            ->getResultArray();

        return view('tenant/complaints/show', [
            'title'  => 'Keluhan ' . esc($row['ticket_number']),
            'tenant' => $tenant,
            'row'    => $row,
            'updates'=> $updates,
        ]);
    }

    public function rate(int $id)
    {
        $tenant = $this->tenant();
        if ($tenant === []) {
            return $this->error('Data penghuni tidak ditemukan.', null, 403);
        }

        $row = $this->db->table('complaints')
            ->where('id', $id)
            ->where('tenant_id', (int) $tenant['id'])
            ->get()
            ->getRowArray();

        if (! $row) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }
        if ($row['status'] !== 'selesai') {
            return $this->error('Hanya keluhan selesai yang dapat diberi rating.', null, 400);
        }

        $rating = (int) $this->request->getPost('rating');
        if ($rating < 1 || $rating > 5) {
            return $this->validationError(['rating' => 'Rating harus 1–5.']);
        }

        $this->db->table('complaints')->where('id', $id)->update([
            'rating'     => $rating,
            'status'     => 'ditutup',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('complaint_updates')->insert([
            'complaint_id' => $id,
            'user_id'      => $this->userId(),
            'message'      => 'Penghuni memberi rating ' . $rating . ' dan menutup keluhan.',
            'status_after' => 'ditutup',
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->logActivity('keluhan', 'beri_rating', $id, null, ['rating' => $rating], $row['property_id']);

        return $this->success('Terima kasih atas rating Anda. Keluhan ditutup.');
    }
}
