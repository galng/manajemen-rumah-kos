<?php

namespace App\Commands;

use App\Services\BillingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark billing:generate — terbitkan tagihan otomatis (idempoten).
 * Jadwal: harian 01.00
 */
class BillingGenerate extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'billing:generate';
    protected $description = 'Terbitkan tagihan sewa otomatis sesuai siklus kontrak (aman dijalankan ulang).';

    public function run(array $params)
    {
        $date = $params['date'] ?? date('Y-m-d');

        CLI::write('Menjalankan penagihan untuk ' . $date, 'yellow');

        $service = new BillingService(db_connect());
        $summary = $service->generateForDate($date);

        CLI::write(sprintf(
            'Selesai: %d tagihan dibuat, %d dilewati, %d gagal.',
            $summary['created'],
            $summary['skipped'],
            $summary['failed']
        ), 'green');

        // Catat ringkasan ke activity_logs
        db_connect()->table('activity_logs')->insert([
            'user_id'     => null,
            'property_id' => null,
            'module'      => 'billing',
            'action'      => 'billing_generate',
            'record_id'   => null,
            'new_values'  => json_encode($summary + ['date' => $date]),
            'ip_address'  => 'cli',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return 0;
    }
}
