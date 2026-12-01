<?php

namespace App\Commands;

use App\Libraries\LicenseService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark license:issue — terbitkan kode lisensi untuk pembeli berbayar.
 *
 * Pemakaian:
 *   php spark license:issue "Nama Pelanggan" --email=pembeli@contoh.id \
 *        --days=365 --notes="INV-2026-001" [--aktif]
 *
 *   --days=0    masa berlaku selamanya (default 365)
 *   --aktif     langsung tandai aktif (untuk instalasi sendiri / demo)
 *
 * Kunci yang tercetak dikirim ke pembeli via email — lihat docs/LISENSI.md
 * untuk template & alur pemberian lisensi.
 */
class IssueLicense extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'license:issue';
    protected $description = 'Terbitkan kode lisensi baru (setelah pembayaran diterima).';

    public function run(array $params)
    {
        $name  = (string) ($params[0] ?? CLI::getOption('nama') ?? '');
        $email = (string) (CLI::getOption('email') ?? '');
        $days  = (int) (CLI::getOption('days') ?? 365);
        $notes = (string) (CLI::getOption('notes') ?? '');
        $aktif = CLI::getOption('aktif') !== null;

        if (trim($name) === '') {
            CLI::error('Nama pelanggan wajib diisi. Contoh: php spark license:issue "CV. Kos Sejahtera" --days=365');

            return 1;
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Email tidak valid: ' . $email);

            return 1;
        }

        $service = new LicenseService();
        $result  = $service->issue($name, $email, $days, $notes !== '' ? $notes : null);

        if (! $result['ok']) {
            CLI::error($result['message']);

            return 1;
        }

        $id = (int) ($result['row']['id'] ?? 0);

        if ($aktif && $id > 0) {
            $db = db_connect();
            $db->table('licenses')->where('id', $id)->update([
                'status'       => LicenseService::STATUS_ACTIVE,
                'activated_at' => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        CLI::write('Kode lisensi berhasil diterbitkan.', 'green');
        CLI::write('  Pelanggan : ' . $name . ($email !== '' ? ' <' . $email . '>' : ''));
        CLI::write('  Masa berlaku : ' . ($days > 0 ? $days . ' hari (s/d ' . date('d M Y', time() + $days * 86400) . ')' : 'selamanya'));
        CLI::write('  Status    : ' . ($aktif ? 'aktif' : LicenseService::STATUS_ISSUED), 'yellow');
        CLI::newline();
        CLI::write('KODE: ' . $result['key'], 'cyan');
        CLI::newline();
        CLI::write('Kirim kode ini ke pembeli — template email: docs/LISENSI.md', 'gray');

        return 0;
    }
}
