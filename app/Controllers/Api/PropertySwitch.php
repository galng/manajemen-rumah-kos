<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class PropertySwitch extends BaseController
{
    public function switch()
    {
        $id   = (int) $this->request->getPost('property_id');
        $user = $this->user();

        if ($id <= 0) {
            return $this->error('Properti tidak valid.');
        }

        if ($user['role'] === 'pengelola') {
            $owned = $this->db->table('property_managers')
                ->where('user_id', (int) $user['id'])
                ->where('property_id', $id)
                ->countAllResults();

            if ($owned === 0) {
                return $this->error('Anda tidak ditugaskan pada properti tersebut.', null, 403);
            }
        }

        $exists = $this->db->table('properties')->where('id', $id)->where('is_active', 1)->countAllResults();
        if ($exists === 0) {
            return $this->error('Properti tidak ditemukan atau nonaktif.');
        }

        $this->session->set('property_id', $id);

        return $this->success('Properti aktif diganti.');
    }
}
