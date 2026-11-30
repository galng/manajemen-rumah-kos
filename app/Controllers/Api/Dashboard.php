<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function stats()
    {
        $db     = $this->db;
        $pid    = $this->propertyId();
        $user   = $this->user();
        $now    = date('Y-m-d');
        $month  = (int) date('n');
        $year   = (int) date('Y');

        // Properti yang terlihat (admin: semua aktif, pengelola: penugasan).
        // Kunci tabel properties adalah 'id', bukan 'property_id'.
        $props = $db->table('properties')->where('is_active', 1);
        $this->scopeProperty($props, '', 'id');
        $propertyIds = array_map(static fn ($p) => (int) $p['id'], $props->get()->getResultArray());

        $inPid = $propertyIds === [] ? [-1] : $propertyIds;

        // Okupansi
        $totalRooms = (int) $db->table('rooms')->whereIn('property_id', $inPid)
            ->whereNotIn('status', ['nonaktif'])->countAllResults();
        $filledRooms = (int) $db->table('rooms')->whereIn('property_id', $inPid)
            ->where('status', 'terisi')->countAllResults();
        $occupancy = $totalRooms > 0 ? round($filledRooms / $totalRooms * 100, 1) : 0;

        // Pendapatan (pembayaran terverifikasi bulan ini, basis kas)
        $income = (float) $db->table('payments')
            ->selectSum('amount')
            ->where('status', 'terverifikasi')
            ->where('paid_at >=', sprintf('%04d-%02d-01', $year, $month))
            ->whereIn('tenant_id', $this->tenantIdsIn($inPid))
            ->get()->getRow()->amount ?? 0;

        if ($this->tenantIdsIn($inPid) === []) {
            $income = 0;
        }

        // Pengeluaran bulan ini
        $expense = (float) ($db->table('expenses')
            ->selectSum('amount')
            ->whereIn('property_id', $inPid)
            ->where('expense_date >=', sprintf('%04d-%02d-01', $year, $month))
            ->get()->getRow()->amount ?? 0);

        // Tunggakan (tagihan terbit/jatuh_tempo/sebagian yang belum lunas)
        $overdue = (float) ($db->table('invoices')
            ->select('SUM(total - paid_amount) AS sisa')
            ->whereIn('property_id', $inPid)
            ->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->get()->getRow()->sisa ?? 0);

        $dueToday = (int) $db->table('invoices')
            ->whereIn('property_id', $inPid)
            ->whereIn('status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->where('due_date', $now)
            ->countAllResults();

        $pendingPayments = (int) $db->table('payments')
            ->where('status', 'menunggu')
            ->whereIn('tenant_id', $this->tenantIdsIn($inPid))
            ->countAllResults();

        $newComplaints = (int) $db->table('complaints')
            ->whereIn('property_id', $inPid)
            ->where('status', 'baru')
            ->countAllResults();

        $emergencyComplaints = (int) $db->table('complaints')
            ->whereIn('property_id', $inPid)
            ->where('priority', 'darurat')
            ->whereIn('status', ['baru', 'diproses'])
            ->countAllResults();

        // Grafik 12 bulan: pendapatan vs pengeluaran
        $labels    = [];
        $incomes   = [];
        $expenses  = [];
        for ($i = 11; $i >= 0; $i--) {
            $ts     = mktime(0, 0, 0, date('n') - $i, 1, date('Y'));
            $m      = (int) date('n', $ts);
            $y      = (int) date('Y', $ts);
            $start  = sprintf('%04d-%02d-01', $y, $m);
            $end    = date('Y-m-t', strtotime($start));

            $labels[] = terbilang_bulan($m) . ' ' . substr((string) $y, 2);

            $inc = (float) ($db->table('payments')
                ->selectSum('amount')
                ->where('status', 'terverifikasi')
                ->where('paid_at >=', $start)
                ->where('paid_at <=', $end . ' 23:59:59')
                ->whereIn('tenant_id', $this->tenantIdsIn($inPid))
                ->get()->getRow()->amount ?? 0);

            $exp = (float) ($db->table('expenses')
                ->selectSum('amount')
                ->whereIn('property_id', $inPid)
                ->where('expense_date >=', $start)
                ->where('expense_date <=', $end)
                ->get()->getRow()->amount ?? 0);

            $incomes[]  = round($inc, 2);
            $expenses[] = round($exp, 2);
        }

        // Okupansi per properti (untuk admin)
        $occupancyPerProperty = [];
        foreach ($propertyIds as $id) {
            $t = (int) $db->table('rooms')->where('property_id', $id)->whereNotIn('status', ['nonaktif'])->countAllResults();
            $f = (int) $db->table('rooms')->where('property_id', $id)->where('status', 'terisi')->countAllResults();
            $occupancyPerProperty[] = [
                'property_id' => $id,
                'total'       => $t,
                'filled'      => $f,
                'percent'     => $t > 0 ? round($f / $t * 100, 1) : 0,
            ];
        }

        // Kontrak mau berakhir 30 hari
        $expiring = $db->table('contracts')
            ->select('contracts.*, rooms.room_number, tenants.full_name')
            ->join('rooms', 'rooms.id = contracts.room_id')
            ->join('tenants', 'tenants.id = contracts.tenant_id')
            ->whereIn('contracts.property_id', $inPid)
            ->where('contracts.status', 'aktif')
            ->where('contracts.end_date <=', date('Y-m-d', strtotime('+30 days')))
            ->where('contracts.end_date >=', $now)
            ->orderBy('contracts.end_date', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();

        // Keluhan prioritas tinggi
        $priorityComplaints = $db->table('complaints')
            ->select('complaints.*, rooms.room_number, tenants.full_name')
            ->join('rooms', 'rooms.id = complaints.room_id', 'left')
            ->join('tenants', 'tenants.id = complaints.tenant_id')
            ->whereIn('complaints.property_id', $inPid)
            ->whereIn('complaints.priority', ['tinggi', 'darurat'])
            ->whereIn('complaints.status', ['baru', 'diproses'])
            ->orderBy('FIELD(complaints.priority, "darurat", "tinggi")')
            ->limit(10)
            ->get()
            ->getResultArray();

        // Perawatan terdekat
        $maintenance = $db->table('maintenance_records')
            ->where('property_id', $pid ?? 0)
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->where('scheduled_date <=', date('Y-m-d', strtotime('+14 days')))
            ->orderBy('scheduled_date', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        if ($user['role'] === 'admin') {
            $maintenance = $db->table('maintenance_records')
                ->whereIn('property_id', $inPid)
                ->whereNotIn('status', ['selesai', 'dibatalkan'])
                ->where('scheduled_date <=', date('Y-m-d', strtotime('+14 days')))
                ->orderBy('scheduled_date', 'ASC')
                ->limit(8)
                ->get()
                ->getResultArray();
        }

        // Peringkat properti berdasarkan pendapatan (admin)
        $ranking = [];
        if ($user['role'] === 'admin') {
            foreach ($propertyIds as $id) {
                $tids = $this->tenantIdsIn([$id]);
                $sum  = $tids === [] ? 0.0 : (float) ($db->table('payments')
                    ->selectSum('amount')
                    ->where('status', 'terverifikasi')
                    ->where('paid_at >=', sprintf('%04d-%02d-01', $year, $month))
                    ->whereIn('tenant_id', $tids)
                    ->get()->getRow()->amount ?? 0);
                $pname = $db->table('properties')->where('id', $id)->get()->getRow()->name ?? '-';
                $ranking[] = ['property_id' => $id, 'name' => $pname, 'income' => $sum];
            }
            usort($ranking, static fn ($a, $b) => $b['income'] <=> $a['income']);
        }

        // Kamar tersedia/terisi/perawatan
        $roomStatus = [
            'tersedia'  => (int) $db->table('rooms')->whereIn('property_id', $inPid)->where('status', 'tersedia')->countAllResults(),
            'terisi'    => $filledRooms,
            'perawatan' => (int) $db->table('rooms')->whereIn('property_id', $inPid)->where('status', 'perawatan')->countAllResults(),
            'nonaktif'  => (int) $db->table('rooms')->whereIn('property_id', $inPid)->where('status', 'nonaktif')->countAllResults(),
        ];

        return $this->success(null, [
            'total_properties'    => count($propertyIds),
            'total_rooms'         => $totalRooms,
            'filled_rooms'        => $filledRooms,
            'occupancy'           => $occupancy,
            'income_month'        => round($income, 2),
            'expense_month'       => round($expense, 2),
            'net_profit'          => round($income - $expense, 2),
            'overdue'             => round($overdue, 2),
            'due_today'           => $dueToday,
            'pending_payments'    => $pendingPayments,
            'new_complaints'      => $newComplaints,
            'emergency_complaints'=> $emergencyComplaints,
            'chart_labels'        => $labels,
            'chart_income'        => $incomes,
            'chart_expense'       => $expenses,
            'occupancy_per_property' => $occupancyPerProperty,
            'room_status'         => $roomStatus,
            'expiring_contracts'  => $expiring,
            'priority_complaints' => $priorityComplaints,
            'maintenance_upcoming'=> $maintenance,
            'ranking'             => $ranking,
        ]);
    }

    /** @return array<int> daftar tenant_id pada properti yang diberikan */
    private function tenantIdsIn(array $propertyIds): array
    {
        if ($propertyIds === []) {
            return [];
        }

        return array_map(
            static fn ($t) => (int) $t['id'],
            $this->db->table('tenants')->whereIn('property_id', $propertyIds)->get()->getResultArray()
        );
    }
}
