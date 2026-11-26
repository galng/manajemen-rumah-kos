<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Laporan keuangan & operasional. Semua method menerima daftar
 * property_id yang boleh diakses (null = semua, untuk admin).
 */
class ReportService
{
    public function __construct(private BaseConnection $db)
    {
    }

    /** @param array<int>|null $propertyIds */
    private function scope(?array $propertyIds, string $alias = ''): callable
    {
        $col = ($alias !== '' ? $alias . '.' : '') . 'property_id';

        return function ($query) use ($propertyIds, $col) {
            if ($propertyIds === null) {
                return $query;
            }
            if ($propertyIds === []) {
                return $query->where($col, -1);
            }

            return $query->whereIn($col, $propertyIds);
        };
    }

    /**
     * Laporan pendapatan sewa per periode.
     *
     * @return array{rows: array, summary: array}
     */
    public function income(?array $propertyIds, string $from, string $to, string $basis = 'kas'): array
    {
        if ($basis === 'akrual') {
            $builder = $this->db->table('invoices')
                ->select("DATE_FORMAT(issue_date, '%Y-%m') AS periode,
                    SUM(subtotal) AS tagihan, SUM(discount) AS diskon,
                    SUM(late_fee) AS denda, SUM(total) AS total,
                    SUM(paid_amount) AS terbayar, (SUM(total) - SUM(paid_amount)) AS sisa")
                ->where('status !=', 'batal')
                ->where('issue_date >=', $from)
                ->where('issue_date <=', $to);

            ($this->scope($propertyIds))($builder);

            $rows = $builder->groupBy('periode')->orderBy('periode')->get()->getResultArray();

            $summary = ['tagihan' => 0, 'terbayar' => 0, 'sisa' => 0];
            foreach ($rows as $r) {
                $summary['tagihan']  += (float) $r['tagihan'];
                $summary['terbayar'] += (float) $r['terbayar'];
                $summary['sisa']     += (float) $r['sisa'];
            }

            return ['rows' => $rows, 'summary' => $summary];
        }

        // Basis kas: pembayaran terverifikasi
        $builder = $this->db->table('payments')
            ->select("DATE_FORMAT(paid_at, '%Y-%m') AS periode,
                COUNT(*) AS jumlah, SUM(amount) AS total,
                SUM(CASE WHEN method = 'tunai' THEN amount ELSE 0 END) AS tunai,
                SUM(CASE WHEN method = 'transfer' THEN amount ELSE 0 END) AS transfer,
                SUM(CASE WHEN method = 'ewallet' THEN amount ELSE 0 END) AS ewallet")
            ->where('status', 'terverifikasi')
            ->where('paid_at >=', $from)
            ->where('paid_at <=', $to . ' 23:59:59');

        // payments tidak punya property_id — sambungkan lewat invoice
        if ($propertyIds !== null) {
            if ($propertyIds === []) {
                $builder->where('payments.invoice_id', -1);
            } else {
                $builder->whereIn('payments.invoice_id', function ($q) use ($propertyIds) {
                    $q->select('id')->from('invoices')->whereIn('property_id', $propertyIds);
                });
            }
        }

        $rows = $builder->groupBy('periode')->orderBy('periode')->get()->getResultArray();

        $summary = ['total' => 0, 'tunai' => 0, 'transfer' => 0, 'ewallet' => 0, 'jumlah' => 0];
        foreach ($rows as $r) {
            $summary['total']    += (float) $r['total'];
            $summary['tunai']    += (float) $r['tunai'];
            $summary['transfer'] += (float) $r['transfer'];
            $summary['ewallet']  += (float) $r['ewallet'];
            $summary['jumlah']   += (int) $r['jumlah'];
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Tunggakan (aging 0–30, 31–60, >60 hari) pada tanggal acuan.
     */
    public function aging(?array $propertyIds, string $asOf): array
    {
        $builder = $this->db->table('invoices')
            ->select('invoices.*')
            ->select('DATEDIFF(' . $this->db->escape($asOf) . ', due_date) AS umur')
            ->select('tenants.full_name, tenants.phone, properties.name AS property_name, rooms.room_number')
            ->join('tenants', 'tenants.id = invoices.tenant_id')
            ->join('properties', 'properties.id = invoices.property_id')
            ->join('contracts', 'contracts.id = invoices.contract_id', 'left')
            ->join('rooms', 'rooms.id = contracts.room_id', 'left')
            ->whereIn('invoices.status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->where('invoices.due_date <', $asOf);

        ($this->scope($propertyIds, 'invoices'))($builder);

        $rows = $builder->orderBy('invoices.due_date', 'ASC')->get()->getResultArray();

        $buckets = ['0-30' => [], '31-60' => [], '60+' => []];
        $summary = ['0-30' => 0.0, '31-60' => 0.0, '60+' => 0.0, 'total' => 0.0];

        foreach ($rows as $r) {
            $sisa  = (float) $r['total'] - (float) $r['paid_amount'];
            $umur  = (int) $r['umur'];
            $key   = match (true) {
                $umur <= 30 => '0-30',
                $umur <= 60 => '31-60',
                default     => '60+',
            };
            $r['sisa'] = $sisa;
            $buckets[$key][] = $r;
            $summary[$key]  += $sisa;
            $summary['total'] += $sisa;
        }

        return ['buckets' => $buckets, 'summary' => $summary];
    }

    /** Pembayaran terverifikasi per metode + per hari. */
    public function payments(?array $propertyIds, string $from, string $to): array
    {
        $builder = $this->db->table('payments')
            ->select("payments.*, tenants.full_name, invoices.invoice_number")
            ->join('tenants', 'tenants.id = payments.tenant_id')
            ->join('invoices', 'invoices.id = payments.invoice_id')
            ->where('payments.status', 'terverifikasi')
            ->where('payments.paid_at >=', $from)
            ->where('payments.paid_at <=', $to . ' 23:59:59');

        if ($propertyIds !== null) {
            if ($propertyIds === []) {
                $builder->where('payments.invoice_id', -1);
            } else {
                $builder->whereIn('invoices.property_id', $propertyIds);
            }
        }

        $rows = $builder->orderBy('payments.paid_at', 'DESC')->get()->getResultArray();

        $byMethod = ['tunai' => 0.0, 'transfer' => 0.0, 'ewallet' => 0.0, 'lainnya' => 0.0];
        $total = 0.0;
        foreach ($rows as $r) {
            $byMethod[$r['method']] = ($byMethod[$r['method']] ?? 0) + (float) $r['amount'];
            $total += (float) $r['amount'];
        }

        return ['rows' => $rows, 'by_method' => $byMethod, 'total' => $total];
    }

    /** Pengeluaran per kategori + per vendor. */
    public function expenses(?array $propertyIds, string $from, string $to): array
    {
        $builder = $this->db->table('expenses')
            ->select('expenses.*, ec.name AS category_name')
            ->join('expense_categories ec', 'ec.id = expenses.category_id')
            ->where('expenses.expense_date >=', $from)
            ->where('expenses.expense_date <=', $to);

        ($this->scope($propertyIds, 'expenses'))($builder);

        $rows = $builder->orderBy('expenses.expense_date', 'DESC')->get()->getResultArray();

        $byCategory = [];
        $byVendor   = [];
        $total      = 0.0;

        foreach ($rows as $r) {
            $byCategory[$r['category_name']] = ($byCategory[$r['category_name']] ?? 0) + (float) $r['amount'];
            $vendor = $r['vendor'] ?: '-';
            $byVendor[$vendor] = ($byVendor[$vendor] ?? 0) + (float) $r['amount'];
            $total += (float) $r['amount'];
        }

        arsort($byCategory);
        arsort($byVendor);

        return ['rows' => $rows, 'by_category' => $byCategory, 'by_vendor' => $byVendor, 'total' => $total];
    }

    /** Laba rugi per bulan: pendapatan (kas) − pengeluaran. */
    public function profitLoss(?array $propertyIds, string $from, string $to): array
    {
        $income  = $this->income($propertyIds, $from, $to, 'kas');
        $expense = $this->expenses($propertyIds, $from, $to);

        // Gabungkan per bulan
        $months = [];
        foreach ($income['rows'] as $r) {
            $months[$r['periode']]['income'] = (float) $r['total'];
        }

        $expBuilder = $this->db->table('expenses')
            ->select("DATE_FORMAT(expense_date, '%Y-%m') AS periode, SUM(amount) AS total")
            ->where('expense_date >=', $from)
            ->where('expense_date <=', $to);

        ($this->scope($propertyIds, 'expenses'))($expBuilder);

        foreach ($expBuilder->groupBy('periode')->orderBy('periode')->get()->getResultArray() as $r) {
            $months[$r['periode']]['expense'] = (float) $r['total'];
        }

        ksort($months);

        $rows = [];
        $totalIncome = $totalExpense = 0.0;

        foreach ($months as $periode => $v) {
            $inc = $v['income'] ?? 0.0;
            $exp = $v['expense'] ?? 0.0;
            $rows[] = [
                'periode' => $periode,
                'income'  => $inc,
                'expense' => $exp,
                'profit'  => $inc - $exp,
            ];
            $totalIncome  += $inc;
            $totalExpense += $exp;
        }

        return [
            'rows'    => $rows,
            'summary' => ['income' => $totalIncome, 'expense' => $totalExpense, 'profit' => $totalIncome - $totalExpense],
        ];
    }

    /** Arus kas: kas masuk (pembayaran) & kas keluar (pengeluaran + refund deposit). */
    public function cashflow(?array $propertyIds, string $from, string $to): array
    {
        $in = $this->income($propertyIds, $from, $to, 'kas');

        $expBuilder = $this->db->table('expenses')
            ->select('SUM(amount) AS total')
            ->where('expense_date >=', $from)
            ->where('expense_date <=', $to);
        ($this->scope($propertyIds, 'expenses'))($expBuilder);
        $expenseOut = (float) ($expBuilder->get()->getRow()->total ?? 0);

        // Refund deposit pada periode
        $refundBuilder = $this->db->table('deposits')
            ->select('SUM(refund_amount) AS total')
            ->where('refunded_at >=', $from)
            ->where('refunded_at <=', $to)
            ->where('refund_amount >', 0);

        if ($propertyIds !== null) {
            if ($propertyIds === []) {
                $refundBuilder->where('contract_id', -1);
            } else {
                $refundBuilder->whereIn('contract_id', function ($q) use ($propertyIds) {
                    $q->select('id')->from('contracts')->whereIn('property_id', $propertyIds);
                });
            }
        }
        $refundOut = (float) ($refundBuilder->get()->getRow()->total ?? 0);

        $inflow  = $in['summary']['total'];
        $outflow = $expenseOut + $refundOut;

        return [
            'inflow'  => $inflow,
            'outflow' => $outflow,
            'net'     => $inflow - $outflow,
            'breakdown' => [
                'pembayaran'     => $inflow,
                'pengeluaran'    => $expenseOut,
                'refund_deposit' => $refundOut,
            ],
        ];
    }

    /** Okupansi: terisi ÷ kamar aktif. */
    public function occupancy(?array $propertyIds): array
    {
        $builder = $this->db->table('rooms')
            ->select("property_id,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'terisi' THEN 1 ELSE 0 END) AS terisi,
                SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) AS tersedia,
                SUM(CASE WHEN status = 'perawatan' THEN 1 ELSE 0 END) AS perawatan,
                SUM(CASE WHEN status = 'nonaktif' THEN 1 ELSE 0 END) AS nonaktif")
            ->where('status !=', 'nonaktif');

        ($this->scope($propertyIds))($builder);

        $rows = $builder->groupBy('property_id')->get()->getResultArray();

        $props = $this->db->table('properties')->select('id, name, code')->get()->getResultArray();
        $map   = array_column($props, null, 'id');

        $out = [];
        $total = $filled = 0;

        foreach ($rows as $r) {
            $t = (int) $r['total'];
            $f = (int) $r['terisi'];
            $out[] = [
                'property_id' => (int) $r['property_id'],
                'code'        => $map[$r['property_id']]['code'] ?? '-',
                'name'        => $map[$r['property_id']]['name'] ?? '-',
                'total'       => $t,
                'terisi'      => $f,
                'tersedia'    => (int) $r['tersedia'],
                'perawatan'   => (int) $r['perawatan'],
                'percent'     => $t > 0 ? round($f / $t * 100, 1) : 0,
            ];
            $total   += $t;
            $filled  += $f;
        }

        return ['rows' => $out, 'overall' => $total > 0 ? round($filled / $total * 100, 1) : 0];
    }

    /** Saldo deposit per status. */
    public function deposits(?array $propertyIds): array
    {
        $builder = $this->db->table('deposits')
            ->select('deposits.status, COUNT(*) AS jumlah, SUM(deposits.amount) AS amount,
                SUM(deposits.deduction_amount) AS potongan, SUM(deposits.refund_amount) AS refund')
            ->join('contracts', 'contracts.id = deposits.contract_id');

        ($this->scope($propertyIds, 'contracts'))($builder);

        $rows = $builder->groupBy('deposits.status')->get()->getResultArray();

        $summary = ['ditahan' => 0.0, 'belum_dibayar' => 0.0, 'dikembalikan' => 0.0, 'dikembalikan_sebagian' => 0.0, 'disita' => 0.0];

        foreach ($rows as $r) {
            $summary[$r['status']] = (float) $r['amount'];
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /** Keluhan & perawatan: jumlah, per kategori, rata-rata waktu selesai. */
    public function complaints(?array $propertyIds, string $from, string $to): array
    {
        $builder = $this->db->table('complaints')
            ->select("complaints.*,
                TIMESTAMPDIFF(DAY, complaints.created_at, complaints.updated_at) AS durasi,
                (SELECT name FROM users WHERE id = complaints.assigned_to) AS assignee_name")
            ->where('complaints.created_at >=', $from)
            ->where('complaints.created_at <=', $to . ' 23:59:59');

        ($this->scope($propertyIds, 'complaints'))($builder);

        $rows = $builder->orderBy('complaints.created_at', 'DESC')->get()->getResultArray();

        $byCategory = [];
        $byStatus   = [];
        $ratings    = [];
        $done       = 0;
        $durasiSum  = 0;

        foreach ($rows as $r) {
            $byCategory[$r['category']] = ($byCategory[$r['category']] ?? 0) + 1;
            $byStatus[$r['status']]     = ($byStatus[$r['status']] ?? 0) + 1;
            if ($r['rating'] !== null) {
                $ratings[] = (int) $r['rating'];
            }
            if (in_array($r['status'], ['selesai', 'ditutup'], true)) {
                $done++;
                $durasiSum += max(0, (int) $r['durasi']);
            }
        }

        return [
            'rows'         => $rows,
            'total'        => count($rows),
            'by_category'  => $byCategory,
            'by_status'    => $byStatus,
            'avg_days'     => $done > 0 ? round($durasiSum / $done, 1) : 0,
            'avg_rating'   => $ratings !== [] ? round(array_sum($ratings) / count($ratings), 2) : null,
        ];
    }

    /** Inventaris: daftar barang & total nilai aset. */
    public function inventory(?array $propertyIds): array
    {
        $builder = $this->db->table('inventory_items')
            ->select('inventory_items.*, rooms.room_number, properties.name AS property_name')
            ->join('rooms', 'rooms.id = inventory_items.room_id', 'left')
            ->join('properties', 'properties.id = inventory_items.property_id');

        ($this->scope($propertyIds, 'inventory_items'))($builder);

        $rows = $builder->orderBy('inventory_items.category')->orderBy('inventory_items.name')->get()->getResultArray();

        $byCategory = [];
        $assetValue = 0.0;
        $lowStock   = [];

        foreach ($rows as $r) {
            $byCategory[$r['category'] ?: 'Lainnya'] = ($byCategory[$r['category'] ?: 'Lainnya'] ?? 0) + 1;
            $assetValue += (float) ($r['purchase_price'] ?? 0) * (int) $r['quantity'];
            if ($r['min_stock'] !== null && (int) $r['quantity'] <= (int) $r['min_stock']) {
                $lowStock[] = $r;
            }
        }

        return ['rows' => $rows, 'by_category' => $byCategory, 'asset_value' => $assetValue, 'low_stock' => $lowStock];
    }

    /** Nama laporan valid untuk route. */
    public static function available(): array
    {
        return [
            'pendapatan'   => 'Pendapatan Sewa',
            'tunggakan'    => 'Tunggakan (Aging)',
            'pembayaran'   => 'Pembayaran',
            'pengeluaran'  => 'Pengeluaran',
            'laba_rugi'    => 'Laba Rugi',
            'arus_kas'     => 'Arus Kas',
            'okupansi'     => 'Okupansi',
            'deposit'      => 'Deposit',
            'keluhan'      => 'Keluhan & Perawatan',
            'inventaris'   => 'Inventaris',
        ];
    }
}
