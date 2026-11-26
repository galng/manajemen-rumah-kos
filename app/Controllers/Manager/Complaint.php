<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\FileUploader;

/**
 * Keluhan penghuni: daftar, detail, ubah status/prioritas, timeline tanggapan.
 */
class Complaint extends BaseController
{
    public function index()
    {
        return view('manager/complaints/index', ['title' => 'Keluhan']);
    }

    public function show(int $id)
    {
        $row = $this->db->table('complaints c')
            ->select('c.*, t.full_name AS tenant_name, r.room_number, u.name AS assigned_name')
            ->join('tenants t', 't.id = c.tenant_id')
            ->join('rooms r', 'r.id = c.room_id', 'left')
            ->join('users u', 'u.id = c.assigned_to', 'left')
            ->where('c.id', $id)
            ->get()
            ->getRowArray();

        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $updates = $this->db->table('complaint_updates cu')
            ->select('cu.*, u.name AS user_name')
            ->join('users u', 'u.id = cu.user_id', 'left')
            ->where('cu.complaint_id', $id)
            ->orderBy('cu.created_at', 'ASC')
            ->get()
            ->getResultArray();

        return view('manager/complaints/show', [
            'title'  => 'Keluhan ' . esc($row['ticket_number']),
            'row'    => $row,
            'updates'=> $updates,
        ]);
    }

    public function edit(int $id)
    {
        $row = $this->db->table('complaints')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }

        return view('manager/complaints/form', ['row' => $row]);
    }

    public function update(int $id)
    {
        // Route :id/update → status update (custom)
        $row = $this->db->table('complaints')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $status   = (string) $this->request->getPost('status');
        $priority = (string) $this->request->getPost('priority');
        $message  = trim((string) $this->request->getPost('message'));

        $allowed = ['baru', 'diproses', 'selesai', 'ditolak', 'ditutup'];
        if (! in_array($status, $allowed, true)) {
            return $this->validationError(['status' => 'Status tidak valid.']);
        }

        $this->db->transBegin();
        try {
            $this->db->table('complaints')->where('id', $id)->update([
                'status'      => $status,
                'priority'    => in_array($priority, ['rendah', 'sedang', 'tinggi', 'darurat'], true) ? $priority : $row['priority'],
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('complaint_updates')->insert([
                'complaint_id' => $id,
                'user_id'      => $this->userId(),
                'message'      => $message ?: 'Status diubah ke ' . $status,
                'status_after' => $status,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();

            $this->logActivity('keluhan', 'status_ubah', $id, ['status' => $row['status']], ['status' => $status],
                $row['property_id']);

            return $this->success("Status keluhan diubah ke $status.");
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->error('Gagal mengupdate keluhan: ' . $e->getMessage());
        }
    }

    public function delete(int $id)
    {
        $row = $this->db->table('complaints')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->assertProperty($row)) {
            return $this->error('Keluhan tidak ditemukan atau akses ditolak.', null, 404);
        }

        $this->db->table('complaint_updates')->where('complaint_id', $id)->delete();
        $this->db->table('complaints')->where('id', $id)->delete();

        $this->logActivity('keluhan', 'dihapus', $id, $row, null, $row['property_id']);

        return $this->success('Keluhan dihapus.');
    }
}
