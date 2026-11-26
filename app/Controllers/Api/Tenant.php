<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class Tenant extends BaseController
{
    /** Pencarian penghuni untuk wizard kontrak: GET /api/tenants/search?q= */
    public function search()
    {
        $q = trim((string) $this->request->getGet('q'));

        $builder = $this->db->table('tenants')
            ->select('id, full_name, nik, phone, status')
            ->where('deleted_at', null);

        $this->scopeProperty($builder);

        if ($q !== '') {
            $builder->groupStart()
                ->like('full_name', $q)
                ->orLike('nik', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }

        $rows = $builder->orderBy('full_name', 'ASC')->limit(15)->get()->getResultArray();

        return $this->success(null, $rows);
    }
}
