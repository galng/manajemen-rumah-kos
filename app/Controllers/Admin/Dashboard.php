<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db = $this->db;

        $propertyIds = array_map(
            static fn ($p) => (int) $p['id'],
            $db->table('properties')->get()->getResultArray()
        );
        $inPid = $propertyIds === [] ? [-1] : $propertyIds;
        $monthStart = date('Y-m-01');

        $totalProperties = count($propertyIds);
        $totalRooms      = (int) $db->table('rooms')->whereIn('property_id', $inPid)->countAllResults();
        $activeRooms     = (int) $db->table('rooms')->whereIn('property_id', $inPid)->whereNotIn('status', ['nonaktif'])->countAllResults();
        $filledRooms     = (int) $db->table('rooms')->whereIn('property_id', $inPid)->where('status', 'terisi')->countAllResults();
        $occupancy       = $activeRooms > 0 ? round($filledRooms / $activeRooms * 100, 1) : 0;

        $tenantIds = array_map(
            static fn ($t) => (int) $t['id'],
            $db->table('tenants')->whereIn('property_id', $inPid)->get()->getResultArray()
        );
        $inTid = $tenantIds === [] ? [-1] : $tenantIds;

        $income = (float) ($db->table('payments')->selectSum('amount')->where('status', 'terverifikasi')
            ->where('paid_at >=', $monthStart)->whereIn('tenant_id', $inTid)->get()->getRow()->amount ?? 0);
        $expense = (float) ($db->table('expenses')->selectSum('amount')
            ->whereIn('property_id', $inPid)->where('expense_date >=', $monthStart)->get()->getRow()->amount ?? 0);
        $overdue = (float) ($db->table('invoices')->select('SUM(total - paid_amount) AS sisa')
            ->whereIn('property_id', $inPid)->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->get()->getRow()->sisa ?? 0);

        // Aktivitas terbaru
        $logs = $db->table('activity_logs')
            ->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();

        // Peringkat properti bulan ini
        $ranking = [];
        foreach ($propertyIds as $pid) {
            $tids = array_map(
                static fn ($t) => (int) $t['id'],
                $db->table('tenants')->where('property_id', $pid)->get()->getResultArray()
            );
            $sum = $tids === [] ? 0.0 : (float) ($db->table('payments')->selectSum('amount')
                ->where('status', 'terverifikasi')->where('paid_at >=', $monthStart)
                ->whereIn('tenant_id', $tids)->get()->getRow()->amount ?? 0);
            $p = $db->table('properties')->where('id', $pid)->get()->getRow();
            $ranking[] = ['code' => $p->code, 'name' => $p->name, 'income' => $sum];
        }
        usort($ranking, static fn ($a, $b) => $b['income'] <=> $a['income']);

        return view('admin/dashboard', [
            'title'           => 'Dashboard Admin',
            'totalProperties' => $totalProperties,
            'totalRooms'      => $totalRooms,
            'occupancy'       => $occupancy,
            'filledRooms'     => $filledRooms,
            'activeRooms'     => $activeRooms,
            'income'          => $income,
            'expense'         => $expense,
            'profit'          => $income - $expense,
            'overdue'         => $overdue,
            'logs'            => $logs,
            'ranking'         => $ranking,
        ]);
    }
}
