<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark backup:db — cadangan database + folder unggahan.
 * Jadwal: harian 02.00
 */
class BackupDb extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'backup:db';
    protected $description = 'Cadangkan database (SQL) dan folder writable/uploads.';

    public function run(array $params)
    {
        $db       = db_connect();
        $dbName   = (string) ($db->query('SELECT DATABASE() AS db')->getRow()->db ?? 'kos');
        $stamp    = date('Ymd_His');
        $dir      = WRITEPATH . 'backups';

        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        // 1. Cadangan database — ekspor per tabel via SELECT (portabel, tanpa mysqldump).
        $tables   = $db->listTables();
        $filename = $dir . '/db_' . $stamp . '.sql';
        $handle   = fopen($filename, 'w');

        if ($handle === false) {
            CLI::error('Gagal membuat berkas cadangan.');

            return 1;
        }

        fwrite($handle, "-- Cadangan KosKu {$stamp}\n-- Database: {$dbName}\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $table) {
            // Lewati tabel migrasi agar restore tidak bentrok versi.
            if ($table === 'migrations') {
                continue;
            }

            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRow();
            if ($createRow) {
                fwrite($handle, $createRow->{'Create Table'} . ";\n\n");
            }

            $rows = $db->query("SELECT * FROM `{$table}`")->getResultArray();
            foreach ($rows as $row) {
                $cols = array_map(static fn ($c) => '`' . $c . '`', array_keys($row));
                $vals = array_map(static fn ($v) => $db->escape($v), array_values($row));
                fwrite($handle, "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
            }
            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        $dbSize = filesize($filename);
        CLI::write('Cadangan database: ' . $filename . ' (' . round($dbSize / 1024, 1) . ' KB)', 'green');

        // 2. Cadangan folder unggahan (zip bila ekstensi tersedia, kalau tidak biarkan)
        $uploads = WRITEPATH . 'uploads';
        if (is_dir($uploads) && class_exists('ZipArchive')) {
            $zipFile = $dir . '/uploads_' . $stamp . '.zip';
            $zip     = new \ZipArchive();
            if ($zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($uploads, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $file) {
                    $zip->addFile($file->getPathname(), 'uploads/' . $relative = substr($file->getPathname(), strlen($uploads) + 1));
                }
                $zip->close();
                CLI::write('Cadangan unggahan: ' . $zipFile, 'green');
            }
        }

        // 3. Bersihkan cadangan luar biasa tua (> 14 hari)
        foreach (glob($dir . '/*') ?: [] as $old) {
            if (filemtime($old) < strtotime('-14 days')) {
                @unlink($old);
            }
        }

        CLI::write('Cadangan selesai.', 'cyan');

        return 0;
    }
}
