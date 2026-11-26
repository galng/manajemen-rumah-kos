<?php

namespace App\Commands;

use App\Services\ContractService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark contract:expire — akhiri kontrak lewat tanggal + pengingat H-30/H-7.
 * Jadwal: harian 00.30
 */
class ContractExpire extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'contract:expire';
    protected $description = 'Akhiri kontrak yang melewati end_date dan kirim pengingat H-30/H-7.';

    public function run(array $params)
    {
        $today   = date('Y-m-d');
        $service = new ContractService(db_connect());
        $result  = $service->processExpiry($today);

        CLI::write(sprintf(
            '%d kontrak diakhiri, %d pengingat dikirim.',
            $result['ended'],
            $result['reminded']
        ), 'green');

        return 0;
    }
}
