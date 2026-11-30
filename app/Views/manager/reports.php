<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Laporan</h1>
        <p class="mt-1 text-sm text-slate-500">
            Rekap keuangan & operasional ·
            <span class="font-semibold text-slate-600"><?= esc($propertyName) ?></span>
            <?php if (($propertyCode ?? '-') !== '-'): ?>
                <span class="font-mono text-xs text-slate-400">(<?= esc($propertyCode) ?>)</span>
            <?php endif ?>
        </p>
        <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
            Cakupan data: <?= esc($scopeLabel) ?>
        </p>
    </div>
</div>

<!-- Pilih laporan -->
<div class="mb-6 flex flex-wrap gap-2">
    <?php foreach ($available as $seg => $name): ?>
        <a href="<?= site_url('manager/reports/' . $seg) ?>"
           class="rounded-full px-4 py-1.5 text-sm font-semibold <?= $seg === $segment ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
            <?= esc($name) ?>
        </a>
    <?php endforeach ?>
</div>

<!-- Filter -->
<form method="get" action="<?= site_url('manager/reports/' . $segment) ?>" class="card mb-6">
    <div class="flex flex-wrap items-end gap-4">
        <?php if (in_array($segment, ['pendapatan', 'pembayaran', 'pengeluaran', 'laba_rugi', 'arus_kas', 'keluhan'], true)): ?>
            <div>
                <label class="label">Dari</label>
                <input class="input" type="month" name="from" value="<?= esc($params['from']) ?>">
            </div>
            <div>
                <label class="label">Sampai</label>
                <input class="input" type="month" name="to" value="<?= esc($params['to']) ?>">
            </div>
        <?php endif ?>

        <?php if ($segment === 'tunggakan'): ?>
            <div>
                <label class="label">Per Tanggal</label>
                <input class="input" type="date" name="as_of" value="<?= esc($params['as_of']) ?>">
            </div>
        <?php endif ?>

        <?php if ($segment === 'pendapatan'): ?>
            <div>
                <label class="label">Basis</label>
                <select class="input" name="basis">
                    <option value="kas" <?= $params['basis'] === 'kas' ? 'selected' : '' ?>>Kas (pembayaran)</option>
                    <option value="akrual" <?= $params['basis'] === 'akrual' ? 'selected' : '' ?>>Akrual (tagihan)</option>
                </select>
            </div>
        <?php endif ?>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Terapkan</button>
            <button type="submit" name="format" value="csv" class="btn-secondary">Ekspor CSV</button>
            <button type="submit" name="format" value="pdf" class="btn-secondary">Ekspor PDF</button>
        </div>
    </div>
</form>

<!-- Hasil -->
<div class="space-y-6">
    <?php
    // Ringkasan angka bila ada
    $summary = $data['summary'] ?? [];
    $cards   = [];
    foreach ($summary as $k => $v) {
        if (is_numeric($v)) {
            $cards[$k] = (float) $v;
        }
    }
    if ($cards !== []):
    ?>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <?php foreach ($cards as $k => $v): ?>
                <div class="card">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400"><?= esc(str_replace('_', ' ', $k)) ?></p>
                    <p class="mt-1 text-lg font-bold text-slate-800"><?= $k === 'jumlah' ? number_format($v, 0, ',', '.') : rupiah($v) ?></p>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <?php
            // Pilih tabel sesuai segmen
            $table = '';

            if ($segment === 'pendapatan') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Periode</th><th class="text-right">Tagihan</th><th class="text-right">Terbayar</th><th class="text-right">Sisa</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    // Basis kas: yang tersedia hanya total terbayar, tagihan/sisa tidak dihitung.
                    $kas = ! isset($r['tagihan']);
                    $table .= '<tr><td>' . tanggal_id($r['periode'] . '-01') . '</td><td class="text-right">' . ($kas ? '–' : rupiah($r['tagihan'] ?? 0))
                        . '</td><td class="text-right">' . rupiah($kas ? ($r['total'] ?? 0) : ($r['terbayar'] ?? 0))
                        . '</td><td class="text-right">' . ($kas ? '–' : rupiah($r['sisa'] ?? 0)) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'tunggakan') {
                $labels = ['0-30' => '0–30 hari', '31-60' => '31–60 hari', '60+' => '> 60 hari'];
                $table .= '<table class="table-base w-full"><thead><tr><th>Umur</th><th>No. Tagihan</th><th>Penghuni</th><th>Kamar</th><th>Properti</th><th>Jatuh Tempo</th><th class="text-right">Sisa</th></tr></thead><tbody>';
                foreach ($data['buckets'] ?? [] as $bucket => $rows) {
                    foreach ($rows as $r) {
                        $table .= '<tr><td>' . esc($labels[$bucket]) . '</td><td class="font-mono text-xs">' . esc($r['invoice_number']) . '</td>'
                            . '<td>' . esc($r['full_name']) . '</td><td>' . esc($r['room_number'] ?? '-') . '</td>'
                            . '<td>' . esc($r['property_name']) . '</td><td>' . tanggal_id($r['due_date']) . '</td>'
                            . '<td class="text-right font-semibold text-red-600">' . rupiah($r['sisa']) . '</td></tr>';
                    }
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'pembayaran') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Kuitansi</th><th>Penghuni</th><th>Tagihan</th><th>Tanggal</th><th>Metode</th><th class="text-right">Nominal</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td class="font-mono text-xs">' . esc($r['payment_number']) . '</td><td>' . esc($r['full_name']) . '</td>'
                        . '<td class="font-mono text-xs">' . esc($r['invoice_number']) . '</td><td>' . tanggal_id($r['paid_at'], true) . '</td>'
                        . '<td>' . esc(ucfirst($r['method'])) . '</td><td class="text-right font-semibold">' . rupiah($r['amount']) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'pengeluaran') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Vendor</th><th class="text-right">Nominal</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td>' . tanggal_id($r['expense_date']) . '</td><td>' . esc($r['category_name']) . '</td>'
                        . '<td>' . esc($r['description']) . '</td><td>' . esc($r['vendor'] ?? '-') . '</td>'
                        . '<td class="text-right font-semibold">' . rupiah($r['amount']) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'laba_rugi') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Periode</th><th class="text-right">Pendapatan</th><th class="text-right">Pengeluaran</th><th class="text-right">Laba Bersih</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td>' . tanggal_id($r['periode'] . '-01') . '</td><td class="text-right">' . rupiah($r['income']) . '</td>'
                        . '<td class="text-right">' . rupiah($r['expense']) . '</td>'
                        . '<td class="text-right font-semibold ' . ($r['profit'] >= 0 ? 'text-emerald-600' : 'text-red-600') . '">' . rupiah($r['profit']) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'arus_kas') {
                $b = $data['breakdown'] ?? [];
                $table .= '<table class="table-base w-full"><thead><tr><th>Komponen</th><th class="text-right">Nominal</th></tr></thead><tbody>'
                    . '<tr><td>Kas masuk — pembayaran terverifikasi</td><td class="text-right">' . rupiah($b['pembayaran'] ?? 0) . '</td></tr>'
                    . '<tr><td>Kas keluar — pengeluaran</td><td class="text-right">(' . rupiah($b['pengeluaran'] ?? 0) . ')</td></tr>'
                    . '<tr><td>Kas keluar — pengembalian deposit</td><td class="text-right">(' . rupiah($b['refund_deposit'] ?? 0) . ')</td></tr>'
                    . '<tr class="font-bold"><td>Arus kas bersih</td><td class="text-right ' . (($data['net'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600') . '">' . rupiah($data['net'] ?? 0) . '</td></tr>'
                    . '</tbody></table>';
            } elseif ($segment === 'okupansi') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Properti</th><th class="text-right">Kamar</th><th class="text-right">Terisi</th><th class="text-right">Tersedia</th><th class="text-right">Perawatan</th><th class="text-right">Okupansi</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td>' . esc($r['name']) . '</td><td class="text-right">' . $r['total'] . '</td>'
                        . '<td class="text-right">' . $r['terisi'] . '</td><td class="text-right">' . $r['tersedia'] . '</td>'
                        . '<td class="text-right">' . $r['perawatan'] . '</td>'
                        . '<td class="text-right font-semibold">' . $r['percent'] . '%</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'deposit') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Status</th><th class="text-right">Jumlah</th><th class="text-right">Nominal</th><th class="text-right">Potongan</th><th class="text-right">Pengembalian</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td>' . badge('deposit', $r['status']) . '</td><td class="text-right">' . (int) $r['jumlah'] . '</td>'
                        . '<td class="text-right">' . rupiah($r['amount']) . '</td><td class="text-right">' . rupiah($r['potongan']) . '</td>'
                        . '<td class="text-right">' . rupiah($r['refund']) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'keluhan') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Tiket</th><th>Judul</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Dibuat</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td class="font-mono text-xs">' . esc($r['ticket_number']) . '</td><td>' . esc($r['title']) . '</td>'
                        . '<td>' . esc(ucfirst($r['category'])) . '</td><td>' . badge('priority', $r['priority']) . '</td>'
                        . '<td>' . badge('complaint', $r['status']) . '</td><td>' . tanggal_id($r['created_at'], true) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            } elseif ($segment === 'inventaris') {
                $table .= '<table class="table-base w-full"><thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Kamar</th><th class="text-right">Jumlah</th><th>Kondisi</th><th class="text-right">Nilai</th></tr></thead><tbody>';
                foreach ($data['rows'] ?? [] as $r) {
                    $table .= '<tr><td class="font-mono text-xs">' . esc($r['code']) . '</td><td>' . esc($r['name']) . '</td>'
                        . '<td>' . esc($r['category'] ?? '-') . '</td><td>' . esc($r['room_number'] ?? 'Gudang') . '</td>'
                        . '<td class="text-right">' . (int) $r['quantity'] . ' ' . esc($r['unit']) . '</td>'
                        . '<td>' . badge('condition', $r['condition']) . '</td>'
                        . '<td class="text-right">' . rupiah(($r['purchase_price'] ?? 0) * $r['quantity']) . '</td></tr>';
                }
                $table .= '</tbody></table>';
            }

            echo $table !== '' ? $table : '<div class="p-6 text-center text-sm text-slate-500">Tidak ada data pada filter ini.</div>';
            ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
