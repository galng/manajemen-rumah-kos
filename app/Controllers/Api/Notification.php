<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class Notification extends BaseController
{
    public function index()
    {
        $rows = $this->db->table('notifications')
            ->where('user_id', $this->userId())
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        return $this->success(null, $rows);
    }

    public function read()
    {
        $id = (int) $this->request->getPost('id');

        $builder = $this->db->table('notifications')->where('user_id', $this->userId());
        if ($id > 0) {
            $builder->where('id', $id);
        }
        $builder->update([
            'is_read'    => 1,
            'read_at'    => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->success('Notifikasi ditandai sudah dibaca.');
    }
}
