<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ActivityLog extends BaseController
{
    public function index()
    {
        $modules = $this->db->table('activity_logs')
            ->select('module')
            ->distinct()
            ->orderBy('module', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/logs', [
            'title'   => 'Log Aktivitas',
            'modules' => array_column($modules, 'module'),
        ]);
    }
}
