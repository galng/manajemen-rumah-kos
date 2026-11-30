<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Services\ReportService;
use App\Libraries\CsvExporter;
use App\Libraries\PdfExporter;

/**
 * Laporan keuangan & operasional dengan ekspor PDF/CSV.
 */
class Report extends BaseController
{
    public function index(string $segment)
    {
        $available = ReportService::available();
        if (! isset($available[$segment])) {
            return redirect()->to('/manager/reports/pendapatan');
        }

        $report = new ReportService($this->db);
        $propertyIds = $this->accessiblePropertyIds();
        $from = $this->request->getGet('from') ?: date('Y-m-01');
        $to   = $this->request->getGet('to') ?: date('Y-m-t');
        $basis = $this->request->getGet('basis') ?: 'kas';
        $format = $this->request->getGet('format');

        // Property scope label untuk tampilan
        $propertyName = null;
        $propertyCode = null;
        $scopeLabel = 'Semua properti';
        if ($propertyIds !== null) {
            if (count($propertyIds) === 1) {
                $p = $this->db->table('properties')->where('id', $propertyIds[0])->get()->getRowArray();
                $propertyName = $p['name'] ?? null;
                $propertyCode = $p['code'] ?? null;
                $scopeLabel = ($p['code'] ?? '') . ' — ' . ($p['name'] ?? '');
            } else {
                $scopeLabel = count($propertyIds) . ' properti';
            }
        }

        $params = ['from' => $from, 'to' => $to, 'basis' => $basis];

        // Hitung data laporan
        $result = null;
        switch ($segment) {
            case 'pendapatan':
                $result = $report->income($propertyIds, $from, $to, $basis);
                break;
            case 'tunggakan':
                $result = $report->aging($propertyIds, $to);
                break;
            case 'pembayaran':
                $result = $report->payments($propertyIds, $from, $to);
                break;
            case 'pengeluaran':
                $result = $report->expenses($propertyIds, $from, $to);
                break;
            case 'laba_rugi':
                $result = $report->profitLoss($propertyIds, $from, $to);
                break;
            case 'arus_kas':
                $result = $report->cashflow($propertyIds, $from, $to);
                break;
            case 'okupansi':
                $result = $report->occupancy($propertyIds);
                break;
            case 'deposit':
                $result = $report->deposits($propertyIds);
                break;
            case 'keluhan':
                $result = $report->complaints($propertyIds, $from, $to);
                break;
            case 'inventaris':
                $result = $report->inventory($propertyIds);
                break;
        }

        // Ekspor langsung bila ?format=csv|pdf
        if ($format === 'csv' || $format === 'pdf') {
            $filename = 'laporan_' . $segment . '_' . date('Ymd');
            $property = null;
            if ($propertyIds !== null && count($propertyIds) === 1) {
                $property = $this->db->table('properties')->where('id', $propertyIds[0])->get()->getRowArray();
            }
            if ($format === 'csv') {
                $csv = $this->csvRows($segment, $result);
                return (new CsvExporter())->download($filename, $csv[0], array_slice($csv, 1));
            }
            return (new PdfExporter())->download('pdf/report', [
                'title'   => 'Laporan ' . $available[$segment],
                'segment' => $segment,
                'label'   => $available[$segment],
                'from'    => $from,
                'to'      => $to,
                'report'  => $result,
                'property'=> $property,
            ], $filename);
        }

        $data = [
            'title'      => 'Laporan ' . $available[$segment],
            'available'  => $available,
            'segment'    => $segment,
            'label'      => $available[$segment],
            'params'     => $params,
            'propertyName' => $propertyName,
            'propertyCode' => $propertyCode,
            'scopeLabel'   => $scopeLabel,
            // View membaca $data['rows'], $data['summary'], dst. (sama seperti view admin)
            'data'         => $result,
        ];

        return view('manager/reports', $data);
    }

    public function export(string $segment, string $format)
    {
        $available = ReportService::available();
        if (! isset($available[$segment])) {
            return $this->error('Laporan tidak dikenal.', null, 404);
        }

        $report  = new ReportService($this->db);
        $propertyIds = $this->accessiblePropertyIds();
        $from = $this->request->getGet('from') ?: date('Y-m-01');
        $to   = $this->request->getGet('to') ?: date('Y-m-t');

        $result = null;
        switch ($segment) {
            case 'pendapatan':
                $result = $report->income($propertyIds, $from, $to, 'kas');
                break;
            case 'tunggakan':
                $result = $report->aging($propertyIds, $to);
                break;
            case 'pembayaran':
                $result = $report->payments($propertyIds, $from, $to);
                break;
            case 'pengeluaran':
                $result = $report->expenses($propertyIds, $from, $to);
                break;
            case 'laba_rugi':
                $result = $report->profitLoss($propertyIds, $from, $to);
                break;
            case 'arus_kas':
                $result = $report->cashflow($propertyIds, $from, $to);
                break;
            case 'okupansi':
                $result = $report->occupancy($propertyIds);
                break;
            case 'deposit':
                $result = $report->deposits($propertyIds);
                break;
            case 'keluhan':
                $result = $report->complaints($propertyIds, $from, $to);
                break;
            case 'inventaris':
                $result = $report->inventory($propertyIds);
                break;
        }

        $filename = 'laporan_' . $segment . '_' . date('Ymd');

        if ($format === 'csv') {
            return (new CsvExporter())->download($filename, $this->csvRows($segment, $result));
        }

        // PDF
        $property = null;
        if ($propertyIds !== null && count($propertyIds) === 1) {
            $property = $this->db->table('properties')->where('id', $propertyIds[0])->get()->getRowArray();
        }

        return (new PdfExporter())->download('pdf/report', [
            'title'   => 'Laporan ' . $available[$segment],
            'segment' => $segment,
            'label'   => $available[$segment],
            'from'    => $from,
            'to'      => $to,
            'report'  => $result,
            'property'=> $property,
        ], $filename);
    }

    // ------------------------------------------------------------------
    // Siapkan baris CSV per segmen laporan
    // ------------------------------------------------------------------

    private function csvRows(string $segment, $result): array
    {
        $rows = [];

        switch ($segment) {
            case 'pendapatan':
                $rows[] = ['Periode', 'Tagihan', 'Diskon', 'Denda', 'Total', 'Terbayar', 'Sisa'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['periode'], $r['tagihan'], $r['diskon'], $r['denda'], $r['total'], $r['terbayar'], $r['sisa']];
                }
                break;

            case 'tunggakan':
                $rows[] = ['Umur', 'Kontrak', 'Penghuni', 'Kamar', 'Properti', 'Jatuh Tempo', 'Total', 'Sisa'];
                foreach (['0-30', '31-60', '60+'] as $b) {
                    foreach ($result['buckets'][$b] ?? [] as $r) {
                        $rows[] = [$b, $r['invoice_number'], $r['full_name'], $r['room_number'], $r['property_name'], $r['due_date'], $r['total'], $r['sisa']];
                    }
                }
                break;

            case 'pembayaran':
                $rows[] = ['Tanggal', 'Nomor', 'Penghuni', 'Tagihan', 'Jumlah', 'Metode'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['paid_at'], $r['payment_number'], $r['full_name'], $r['invoice_number'], $r['amount'], $r['method']];
                }
                break;

            case 'pengeluaran':
                $rows[] = ['Tanggal', 'Kategori', 'Deskripsi', 'Vendor', 'Jumlah'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['expense_date'], $r['category_name'], $r['description'], $r['vendor'], $r['amount']];
                }
                break;

            case 'laba_rugi':
                $rows[] = ['Periode', 'Pendapatan', 'Pengeluaran', 'Laba/Rugi'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['periode'], $r['income'], $r['expense'], $r['profit']];
                }
                break;

            case 'arus_kas':
                $rows[] = ['Keterangan', 'Nominal'];
                $rows[] = ['Pemasok (pembayaran)', $result['inflow']];
                $rows[] = ['Pengeluaran', $result['outflow']];
                $rows[] = ['Netto', $result['net']];
                break;

            case 'okupansi':
                $rows[] = ['Properti', 'Kode', 'Total Kamar', 'Terisi', 'Tersedia', 'Perawatan', 'Okupansi %'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['name'], $r['code'], $r['total'], $r['terisi'], $r['tersedia'], $r['perawatan'], $r['percent']];
                }
                break;

            case 'deposit':
                $rows[] = ['Status', 'Jumlah', 'Nominal', 'Potongan', 'Refund'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['status'], $r['jumlah'], $r['amount'], $r['potongan'], $r['refund']];
                }
                break;

            case 'keluhan':
                $rows[] = ['Tanggal', 'Tiket', 'Judul', 'Penghuni', 'Kategori', 'Prioritas', 'Status', 'Durasi (hari)'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['created_at'], $r['ticket_number'], $r['title'], $r['full_name'], $r['category'], $r['priority'], $r['status'], $r['durasi']];
                }
                break;

            case 'inventaris':
                $rows[] = ['Kode', 'Nama', 'Kategori', 'Kamar', 'Qty', 'Satuan', 'Kondisi', 'Harga Beli'];
                foreach ($result['rows'] ?? [] as $r) {
                    $rows[] = [$r['code'], $r['name'], $r['category'], $r['room_number'] ?? '-', $r['quantity'], $r['unit'], $r['condition'], $r['purchase_price']];
                }
                break;
        }

        return $rows;
    }
}
