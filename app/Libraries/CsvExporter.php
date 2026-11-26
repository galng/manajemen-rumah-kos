<?php

namespace App\Libraries;

/**
 * Ekspor CSV: pemisah titik koma + BOM UTF-8 (benar di Excel Indonesia).
 * Ekspor besar memakai streaming baris demi baris.
 */
class CsvExporter
{
    /**
     * @param string $filename  nama berkas tanpa ekstensi
     * @param array $headers  judul kolom
     * @param iterable $rows  baris data (array)
     * @param callable|null $mapper  memetakan record mentah → baris CSV
     * @return void  mengirim response dan berhenti
     */
    public function download(string $filename, array $headers, iterable $rows, ?callable $mapper = null): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // BOM UTF-8 agar Excel membaca UTF-8 dengan benar.
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, $headers, ';', '"', '\\');

        foreach ($rows as $row) {
            $data = $mapper ? $mapper($row) : $row;
            fputcsv($out, $data, ';', '"', '\\');
        }

        fclose($out);
        exit;
    }
}
