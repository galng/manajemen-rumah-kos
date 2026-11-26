<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Penagihan otomatis & manual. Idempoten: kunci dedupe_key mencegah
 * tagihan otomatis ganda meski perintah dijalankan berulang.
 */
class BillingService
{
    public function __construct(private BaseConnection $db)
    {
    }

    /**
     * Terbitkan tagihan untuk tanggal tertentu (dipanggil spark billing:generate).
     *
     * @return array{created:int, skipped:int, failed:int}
     */
    public function generateForDate(string $date): array
    {
        $summary = ['created' => 0, 'skipped' => 0, 'failed' => 0];
        [$month, $year] = [(int) date('n', strtotime($date)), (int) date('Y', strtotime($date))];

        // Kontrak aktif yang jatuh tempo tagihan pada tanggal ini,
        // atau kontrak yang periodenya belum pernah ditagih.
        $contracts = $this->db->table('contracts')
            ->select('contracts.*, properties.invoice_due_day, properties.name AS property_name, rooms.room_number')
            ->join('properties', 'properties.id = contracts.property_id')
            ->join('rooms', 'rooms.id = contracts.room_id')
            ->where('contracts.status', 'aktif')
            ->where('contracts.start_date <=', $date)
            ->where('contracts.deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($contracts as $contract) {
            try {
                // Hanya tagih periode yang mencakup tanggal ini dan sesuai billing_day.
                if (! $this->dueForPeriod($contract, $month, $year, $date)) {
                    $summary['skipped']++;
                    continue;
                }

                if ($this->existsForPeriod((int) $contract['id'], $month, $year)) {
                    $summary['skipped']++;
                    continue;
                }

                $this->db->transBegin();

                $invoiceId = $this->createFromContract($contract, $month, $year);
                $this->db->transCommit();

                $summary['created']++;
            } catch (\Throwable $e) {
                $this->db->transRollback();
                log_message('error', 'billing:generate gagal untuk kontrak {id}: {msg}', [
                    'id'  => $contract['id'],
                    'msg' => $e->getMessage(),
                ]);
                $summary['failed']++;
            }
        }

        return $summary;
    }

    /** Apakah kontrak ini wajib ditagih pada periode tsb? */
    private function dueForPeriod(array $contract, int $month, int $year, string $date): bool
    {
        $start = strtotime($contract['start_date']);
        $end   = strtotime($contract['end_date']);

        // Periode tagihan harus berada dalam masa sewa.
        $periodStart = mktime(0, 0, 0, $month, 1, $year);
        $periodEnd   = strtotime(date('Y-m-t', $periodStart));

        if ($periodEnd < $start || $periodStart > $end) {
            return false;
        }

        // billing_cycle tahunan: hanya periode pertama (bulan mulai) yang ditagih penuh.
        if ($contract['billing_cycle'] === 'tahunan') {
            return $month === (int) date('n', $start) && $year === (int) date('Y', $start);
        }

        // Bulanan: tagih pada billing_day, atau tanggal berapa pun bila billing_day
        // sudah terlampaui pada bulan berjalan (menangkap yang terlewat).
        $billingDay = (int) $contract['billing_day'];
        $today      = (int) date('j', strtotime($date));
        $isDueDay   = $today === $billingDay;
        $pastDueDay = $today > $billingDay;

        // Untuk cron harian: tanggal hari ini == billing_day, ATAU billing_day sudah
        // lewat dan periode ini belum ditagih (ditangani existsForPeriod).
        return $isDueDay || ($pastDueDay && $this->isCurrentMonth($month, $year));
    }

    private function isCurrentMonth(int $month, int $year): bool
    {
        return $month === (int) date('n') && $year === (int) date('Y');
    }

    public function existsForPeriod(int $contractId, int $month, int $year): bool
    {
        return $this->db->table('invoices')
            ->where('contract_id', $contractId)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->where('source', 'otomatis')
            ->countAllResults() > 0;
    }

    /**
     * Buat invoice + item dari kontrak. Mengembalikan invoice_id.
     * Sudah dalam transaksi oleh pemanggil.
     */
    public function createFromContract(array $contract, int $month, int $year): int
    {
        $dueDay  = (int) ($contract['invoice_due_day'] ?? 5);
        $issue   = sprintf('%04d-%02d-01', $year, $month);
        $dueDate = sprintf('%04d-%02d-%02d', $year, $month, min($dueDay, (int) date('t', strtotime($issue))));

        $invoiceNumber = berikutnya_nomor('invoices', 'invoice_number', 'INV');

        $this->db->table('invoices')->insert([
            'invoice_number' => $invoiceNumber,
            'property_id'    => (int) $contract['property_id'],
            'contract_id'    => (int) $contract['id'],
            'tenant_id'      => (int) $contract['tenant_id'],
            'period_month'   => $month,
            'period_year'    => $year,
            'issue_date'     => $issue,
            'due_date'       => $dueDate,
            'subtotal'       => 0,
            'discount'       => 0,
            'late_fee'       => 0,
            'total'          => 0,
            'paid_amount'    => 0,
            'status'         => 'terbit',
            'source'         => 'otomatis',
            'dedupe_key'     => $contract['id'] . ':' . $month . ':' . $year,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $invoiceId = (int) $this->db->insertID();

        $subtotal = 0.0;

        // 1. Sewa kamar
        $rent = (float) $contract['rent_amount'];
        if ($contract['billing_cycle'] === 'tahunan') {
            // Sudah tahunan: sewa dibayar penuh di periode pertama.
            $rent = (float) $contract['rent_amount'];
        }
        $subtotal += $rent;
        $this->addItem($invoiceId, 'sewa', 'Sewa kamar ' . ($contract['room_number'] ?? '') . ' — ' . terbilang_bulan($month) . ' ' . $year, 1, $rent);

        // 2. Biaya tambahan tetap
        $services = $this->db->table('contract_services')
            ->where('contract_id', (int) $contract['id'])
            ->get()
            ->getResultArray();

        foreach ($services as $svc) {
            if ((int) $svc['is_recurring'] !== 1) {
                continue;
            }
            $amt = (float) $svc['amount'];
            $subtotal += $amt;
            $this->addItem($invoiceId, 'lainnya', $svc['name'], 1, $amt);
        }

        // 3. Meteran listrik/air yang belum ditagihkan
        $meters = $this->db->table('meter_readings')
            ->where('room_id', (int) $contract['room_id'])
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->where('invoice_id', null)
            ->get()
            ->getResultArray();

        foreach ($meters as $meter) {
            $amt = (float) $meter['amount'];
            if ($amt <= 0) {
                continue;
            }
            $subtotal += $amt;
            $this->addItem(
                $invoiceId,
                $meter['type'] === 'listrik' ? 'listrik' : 'air',
                'Pemakaian ' . ucfirst($meter['type']) . ' ' . terbilang_bulan($month) . ' ' . $year,
                1,
                $amt
            );

            $this->db->table('meter_readings')
                ->where('id', (int) $meter['id'])
                ->update(['invoice_id' => $invoiceId, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // 4. Deposit (sekali saat kontrak baru — bila belum ada invoice yang memuatnya)
        if ($this->shouldChargeDeposit((int) $contract['id'], $month, $year)) {
            $dep = (float) $contract['deposit_amount'];
            if ($dep > 0) {
                $subtotal += $dep;
                $this->addItem($invoiceId, 'lainnya', 'Deposit kamar', 1, $dep);
            }
        }

        // Tutup total
        $this->db->table('invoices')->where('id', $invoiceId)->update([
            'subtotal'   => $subtotal,
            'total'      => $subtotal,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Tandai meteran terpakai sudah di atas; catat log ringkas
        $this->db->table('activity_logs')->insert([
            'user_id'     => null,
            'property_id' => (int) $contract['property_id'],
            'module'      => 'billing',
            'action'      => 'invoice_otomatis_dibuat',
            'record_id'   => $invoiceId,
            'new_values'  => json_encode(['invoice_number' => $invoiceNumber, 'total' => $subtotal]),
            'ip_address'  => 'cli',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return $invoiceId;
    }

    /** Deposit dikenakan pada tagihan periode pertama kontrak saja. */
    private function shouldChargeDeposit(int $contractId, int $month, int $year): bool
    {
        $contract = $this->db->table('contracts')->where('id', $contractId)->get()->getRowArray();
        if (! $contract) {
            return false;
        }

        return $month === (int) date('n', strtotime($contract['start_date']))
            && $year === (int) date('Y', strtotime($contract['start_date']));
    }

    private function addItem(int $invoiceId, string $type, string $desc, float $qty, float $price): void
    {
        $this->db->table('invoice_items')->insert([
            'invoice_id'  => $invoiceId,
            'item_type'   => $type,
            'description' => $desc,
            'qty'         => $qty,
            'unit_price'  => $price,
            'amount'      => $qty * $price,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Tagihan manual multi-item.
     *
     * @param array $data    header invoice (property_id, contract_id, tenant_id, period, due_date, discount, status, notes)
     * @param array $items   [['item_type','description','qty','unit_price'], ...]
     * @return array{0:int,1:?string} [invoice_id, galat]
     */
    public function createManual(array $data, array $items): array
    {
        if ($items === []) {
            return [0, 'Minimal satu item tagihan.'];
        }

        $this->db->transBegin();

        try {
            $subtotal = 0.0;
            foreach ($items as $it) {
                $qty   = max(0, (float) ($it['qty'] ?? 1));
                $price = max(0, (float) ($it['unit_price'] ?? 0));
                $subtotal += $qty * $price;
            }

            $discount = max(0, (float) ($data['discount'] ?? 0));
            $lateFee  = max(0, (float) ($data['late_fee'] ?? 0));
            $total    = max(0, $subtotal - $discount + $lateFee);

            $this->db->table('invoices')->insert([
                'invoice_number' => berikutnya_nomor('invoices', 'invoice_number', 'INV'),
                'property_id'    => (int) $data['property_id'],
                'contract_id'    => (int) $data['contract_id'],
                'tenant_id'      => (int) $data['tenant_id'],
                'period_month'   => (int) $data['period_month'],
                'period_year'    => (int) $data['period_year'],
                'issue_date'     => $data['issue_date'] ?? date('Y-m-d'),
                'due_date'       => $data['due_date'] ?? date('Y-m-d', strtotime('+7 days')),
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'late_fee'       => $lateFee,
                'total'          => $total,
                'paid_amount'    => 0,
                'status'         => $data['status'] ?? 'draft',
                'source'         => 'manual',
                'dedupe_key'     => null,
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $invoiceId = (int) $this->db->insertID();

            foreach ($items as $it) {
                $qty   = max(0, (float) ($it['qty'] ?? 1));
                $price = max(0, (float) ($it['unit_price'] ?? 0));
                $this->addItem(
                    $invoiceId,
                    (string) ($it['item_type'] ?? 'lainnya'),
                    (string) ($it['description'] ?? 'Item'),
                    $qty,
                    $price
                );
            }

            $this->db->transCommit();

            return [$invoiceId, null];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [0, 'Gagal menyimpan tagihan: ' . $e->getMessage()];
        }
    }

    /**
     * Perbarui status invoice berdasarkan paid_amount.
     * dipakai PaymentService setelah verifikasi/pembatalan.
     */
    public function refreshStatus(int $invoiceId): string
    {
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if (! $invoice) {
            return '';
        }

        if ($invoice['status'] === 'batal') {
            return 'batal';
        }

        $paid = (float) $invoice['paid_amount'];
        $total = (float) $invoice['total'];

        $status = match (true) {
            $paid <= 0              => $invoice['source'] === 'manual' && $invoice['status'] === 'draft' ? 'draft' : 'terbit',
            $paid + 0.001 >= $total => 'lunas',
            default                 => 'sebagian',
        };

        $this->db->table('invoices')->where('id', $invoiceId)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $status;
    }

    /**
     * Tandai invoice terlambat + tambah denda sesuai aturan properti.
     * Dipakai spark invoice:remind.
     *
     * @return array{overdue:int, fined:int}
     */
    public function markOverdueAndFine(): array
    {
        $today = date('Y-m-d');
        $overdue = $this->db->table('invoices')
            ->select('invoices.*, properties.late_fee_type, properties.late_fee_value')
            ->join('properties', 'properties.id = invoices.property_id')
            ->whereIn('invoices.status', ['terbit', 'sebagian'])
            ->where('invoices.due_date <', $today)
            ->get()
            ->getResultArray();

        $count = 0;
        $fined = 0;

        foreach ($overdue as $inv) {
            $this->db->transBegin();

            // Denda hanya sekali (item denda sudah ada = tidak ditambah lagi).
            $hasFine = $this->db->table('invoice_items')
                ->where('invoice_id', (int) $inv['id'])
                ->where('item_type', 'denda')
                ->countAllResults() > 0;

            $lateFee = (float) $inv['late_fee'];

            if (! $hasFine && $inv['late_fee_type'] !== 'none') {
                $fine = $inv['late_fee_type'] === 'flat'
                    ? (float) $inv['late_fee_value']
                    : round((float) $inv['subtotal'] * (float) $inv['late_fee_value'] / 100, 2);

                if ($fine > 0) {
                    $lateFee = $fine;
                    $this->addItem((int) $inv['id'], 'denda', 'Denda keterlambatan', 1, $fine);
                    $fined++;
                }
            }

            $this->db->table('invoices')->where('id', (int) $inv['id'])->update([
                'status'     => 'jatuh_tempo',
                'late_fee'   => $lateFee,
                'total'      => (float) $inv['subtotal'] - (float) $inv['discount'] + $lateFee,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();
            $count++;
        }

        return ['overdue' => $count, 'fined' => $fined];
    }

    /** Tagihan yang jatuh tempo H-3 dan H+1 (untuk pengingat). */
    public function dueForReminder(string $date): array
    {
        $h3 = date('Y-m-d', strtotime($date . ' +3 days'));
        $h1 = date('Y-m-d', strtotime($date . ' -1 day'));

        return $this->db->table('invoices')
            ->select('invoices.*, tenants.full_name, tenants.user_id, tenants.email, tenants.phone, properties.name AS property_name, properties.phone AS property_phone')
            ->join('tenants', 'tenants.id = invoices.tenant_id')
            ->join('properties', 'properties.id = invoices.property_id')
            ->whereIn('invoices.status', ['terbit', 'sebagian', 'jatuh_tempo'])
            ->where('(invoices.due_date = ' . $this->db->escape($h3) . ' OR invoices.due_date = ' . $this->db->escape($h1) . ')')
            ->get()
            ->getResultArray();
    }
}
