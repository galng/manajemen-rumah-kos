<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark maintenance:remind — pengingat jadwal perawatan preventif.
 * Jadwal: harian 07.00
 */
class MaintenanceRemind extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'maintenance:remind';
    protected $description = 'Kirim pengingat jadwal perawatan preventif (7 hari ke depan & terlambat).';

    public function run(array $params)
    {
        $db    = db_connect();
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime('+7 days'));

        $rows = $db->table('maintenance_records')
            ->select('maintenance_records.*, rooms.room_number, properties.name AS property_name')
            ->join('rooms', 'rooms.id = maintenance_records.room_id', 'left')
            ->join('properties', 'properties.id = maintenance_records.property_id')
            ->whereNotIn('maintenance_records.status', ['selesai', 'dibatalkan'])
            ->where('maintenance_records.scheduled_date <=', $limit)
            ->get()
            ->getResultArray();

        $sent = 0;

        foreach ($rows as $m) {
            $isLate = $m['scheduled_date'] < $today;
            $title  = $isLate
                ? 'Perawatan terlambat: ' . ($m['title'] ?? $m['type'])
                : 'Perawatan dijadwalkan ' . tanggal_id($m['scheduled_date']);

            // Pengelola properti + admin
            $managerIds = $db->table('property_managers')
                ->where('property_id', (int) $m['property_id'])
                ->get()->getResultArray();
            $managerIds = array_map(static fn ($r) => (int) $r['user_id'], $managerIds);

            $adminIds = $db->table('users')->where('role', 'admin')->where('is_active', 1)->get()->getResultArray();
            $adminIds = array_map(static fn ($r) => (int) $r['id'], $adminIds);

            foreach (array_unique(array_merge($managerIds, $adminIds)) as $uid) {
                $exists = $db->table('notifications')
                    ->where('user_id', $uid)
                    ->where('title', $title)
                    ->where('created_at >=', $today)
                    ->countAllResults();

                if ($exists > 0) {
                    continue;
                }

                $db->table('notifications')->insert([
                    'user_id'    => $uid,
                    'title'      => $title,
                    'message'    => ($m['property_name'] ?? '') . ($m['room_number'] ? ' · Kamar ' . $m['room_number'] : '')
                        . ($m['technician'] ? ' · Teknisi: ' . $m['technician'] : ''),
                    'link'       => '/manager/maintenance',
                    'is_read'    => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                $sent++;
            }
        }

        CLI::write(sprintf('%d pengingat perawatan dikirim.', $sent), 'green');

        return 0;
    }
}
