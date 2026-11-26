<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\CsvExporter;
use App\Services\ReportService;

/**
 * Laporan konsolidasi (semua properti) + ekspor PDF/CSV.
 */
class Report extends BaseController
{
    private ReportService $reports;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->reports = new ReportService($this->db);
    }

    public function index(string $segment)
    {
        $available = ReportService::available();
        if (! isset($available[$segment])) {
            return view('errors/404');
        }

        $params = $this->filters();
        $data   = $this->compute($segment, $params);

        return view('admin/reports', [
            'title'     => 'Laporan · ' . $available[$segment],
            'segment'   => $segment,
            'available' => $available,
            'params'    => $params,
            'data'      => $data,
            'scope'     => 'admin',
        ]);
    }

    public function export(string $segment, string $format)
    {
        $available = ReportService::available();
        if (! isset($available[$segment])) {
            return view('errors/404');
        }

        $params = $this->filters();
        $data   = $this->compute($segment, $params);
        $title  = $available[$segment];
        $stamp  = date('Ymd');

        if ($format === 'csv') {
            $csv = new CsvExporter();

            [$headers, $rows] = $this->csvRows($segment, $data);
            $csv->download('laporan_' . $segment . '_' . $stamp, $headers, $rows);
        }

        // PDF
        $pdf = new \App\Libraries\PdfExporter();
        $pdf->download('pdf/report', [
            'title'    => $title,
            'params'   => $params,
            'data'     => $data,
            'segment'  => $segment,
            'headers'  => $this->csvRows($segment, $data)[0],
            'rows'     => $this->csvRows($segment, $data)[1],
            'scope'    => 'Semua Properti',
            'generated'=> date('d M Y H:i'),
        ], 'laporan_' . $segment . '_' . $stamp);
    }

    // ------------------------------------------------------------------

    private function filters(): array
    {
        return [
            'from'  => $this->request->getGet('from') ?: date('Y-m-01'),
            'to'    => $this->request->getGet('to') ?: date('Y-m-t'),
            'as_of' => $this->request->getGet('as_of') ?: date('Y-m-d'),
            'basis' => $this->request->getGet('basis') ?: 'kas',
        ];
    }

    private function compute(string $segment, array $p): array
    {
        $all = null; // admin: semua properti

        return match ($segment) {
            'pendapatan'  => $this->reports->income($all, $p['from'], $p['to'], $p['basis']),
            'tunggakan'   => $this->reports->aging($all, $p['as_of']),
            'pembayaran'  => $this->reports->payments($all, $p['from'], $p['to']),
            'pengeluaran' => $this->reports->expenses($all, $p['from'], $p['to']),
            'laba_rugi'   => $this->reports->profitLoss($all, $p['from'], $p['to']),
            'arus_kas'    => $this->reports->cashflow($all, $p['from'], $p['to']),
            'okupansi'    => $this->reports->occupancy($all),
            'deposit'     => $this->reports->deposits($all),
            'keluhan'     => $this->reports->complaints($all, $p['from'], $p['to']),
            'inventaris'  => $this->reports->inventory($all),
            default       => ['rows' => []],
        };
    }

    /** @return array{0:array,1:array} [headers, rows] */
    private function csvRows(string $segment, array $data): array
    {
        return match ($segment) {
            'pendapatan' => [
                ['Periode', 'Tagihan', 'Terbayar', 'Sisa'],
                array_map(static fn ($r) => [$r['periode'], $r['tagihan'] ?? $r['total'], $r['terbayar'] ?? 0, $r['sisa'] ?? 0], $data['rows'] ?? []),
            ],
            'tunggakan' => [
                ['No. Tagihan', 'Penghuni', 'Kamar', 'Properti', 'Jatuh Tempo', 'Total', 'Terbayar', 'Sisa', 'Umur (hari)'],
                array_map(static fn ($r) => [
                    $r['invoice_number'], $r['full_name'], $r['room_number'] ?? '-', $r['property_name'],
                    $r['due_date'], $r['total'], $r['paid_amount'], $r['sisa'], $r['umur'],
                ], array_merge($data['buckets']['0-30'] ?? [], $data['buckets']['31-60'] ?? [], $data['buckets']['60+'] ?? [])),
            ],
            'pembayaran' => [
                ['No. Kuitansi', 'Penghuni', 'No. Tagihan', 'Nominal', 'Metode', 'Tanggal', 'Status'],
                array_map(static fn ($r) => [
                    $r['payment_number'], $r['full_name'], $r['invoice_number'], $r['amount'], $r['method'], $r['paid_at'], $r['status'],
                ], $data['rows'] ?? []),
            ],
            'pengeluaran' => [
                ['Tanggal', 'Kategori', 'Deskripsi', 'Vendor', 'Nominal'],
                array_map(static fn ($r) => [
                    $r['expense_date'], $r['category_name'], $r['description'], $r['vendor'] ?? '', $r['amount'],
                ], $data['rows'] ?? []),
            ],
            'laba_rugi' => [
                ['Periode', 'Pendapatan', 'Pengeluaran', 'Laba Bersih'],
                array_map(static fn ($r) => [$r['periode'], $r['income'], $r['expense'], $r['profit']], $data['rows'] ?? []),
            ],
            'arus_kas' => [
                ['Komponen', 'Nominal'],
                [
                    ['Pembayaran masuk', $data['breakdown']['pembayaran'] ?? 0],
                    ['Pengeluaran keluar', $data['breakdown']['pengeluaran'] ?? 0],
                    ['Pengembalian deposit', $data['breakdown']['refund_deposit'] ?? 0],
                    ['Arus kas bersih', $data['net'] ?? 0],
                ],
            ],
            'okupansi' => [
                ['Properti', 'Kode', 'Total Kamar', 'Terisi', 'Tersedia', 'Perawatan', 'Okupansi (%)'],
                array_map(static fn ($r) => [
                    $r['name'], $r['code'], $r['total'], $r['terisi'], $r['tersedia'], $r['perawatan'], $r['percent'],
                ], $data['rows'] ?? []),
            ],
            'deposit' => [
                ['Status', 'Jumlah', 'Nominal', 'Potongan', 'Pengembalian'],
                array_map(static fn ($r) => [
                    $r['status'], $r['jumlah'], $r['amount'], $r['potongan'], $r['refund'],
                ], $data['rows'] ?? []),
            ],
            'keluhan' => [
                ['Tiket', 'Judul', 'Kategori', 'Prioritas', 'Status', 'Dibuat'],
                array_map(static fn ($r) => [
                    $r['ticket_number'], $r['title'], $r['category'], $r['priority'], $r['status'], $r['created_at'],
                ], $data['rows'] ?? []),
            ],
            'inventaris' => [
                ['Kode', 'Nama', 'Kategori', 'Kamar', 'Jumlah', 'Satuan', 'Kondisi', 'Harga Beli'],
                array_map(static fn ($r) => [
                    $r['code'], $r['name'], $r['category'] ?? '', $r['room_number'] ?? 'Gudang', $r['quantity'], $r['unit'], $r['condition'], $r['purchase_price'] ?? '',
                ], $data['rows'] ?? []),
            ],
            default => [[], []],
        };
    }
}
