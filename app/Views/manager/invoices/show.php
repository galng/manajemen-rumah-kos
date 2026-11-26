<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Tagihan <?= esc($row['invoice_number']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Detail tagihan, item, dan riwayat pembayaran.</p>
    </div>
    <div class="flex gap-2">
        <a href="/manager/invoices" class="btn-secondary">← Kembali</a>
        <?php if ($row['status'] === 'draft'): ?>
            <button class="action-post btn-sm btn-primary" href="/manager/invoices/<?= $row['id'] ?>/publish" data-confirm="Terbitkan tagihan ini?">Terbitkan</button>
        <?php endif; ?>
        <?php if (! in_array($row['status'], ['lunas','batal'], true)): ?>
            <button class="btn-primary js-pay" data-invoice="<?= $row['id'] ?>" data-title="Terima Pembayaran">Terima Bayar</button>
        <?php endif; ?>
        <a href="/manager/invoices/<?= $row['id'] ?>/pdf" target="_blank" class="btn-secondary">PDF</a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Tagihan</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nomor</td><td class="font-medium font-mono"><?= esc($row['invoice_number']) ?></td></tr>
            <tr><td class="text-slate-500">Penghuni</td><td class="font-medium"><?= esc($row['tenant_name']) ?></td></tr>
            <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number']) ?></td></tr>
            <tr><td class="text-slate-500">Periode</td><td class="font-medium"><?= esc($row['period'] ?? '-') ?></td></tr>
            <tr><td class="text-slate-500">Terbit</td><td class="font-medium"><?= tanggal_id($row['issue_date']) ?></td></tr>
            <tr><td class="text-slate-500">Jatuh Tempo</td><td class="font-medium"><?= tanggal_id($row['due_date']) ?></td></tr>
            <tr><td class="text-slate-500">Sumber</td><td class="font-medium"><?= esc(ucfirst($row['source'])) ?></td></tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('invoice', $row['status']) ?></td>
            </tr>
        </table>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Ringkasan Biaya</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Subtotal</td><td class="font-medium text-right"><?= rupiah($row['subtotal']) ?></td></tr>
            <tr><td class="text-slate-500">Diskon</td><td class="font-medium text-right">- <?= rupiah($row['discount']) ?></td></tr>
            <tr><td class="text-slate-500">Denda</td><td class="font-medium text-right">+ <?= rupiah($row['late_fee']) ?></td></tr>
            <tr class="font-bold border-t border-slate-200 pt-2"><td class="text-slate-500">Total</td><td class="font-medium text-right text-blue-700"><?= rupiah($row['total']) ?></td></tr>
            <tr><td class="text-slate-500">Terbayar</td><td class="font-medium text-right"><?= rupiah($row['paid_amount']) ?></td></tr>
            <tr><td class="text-slate-500">Sisa</td>
                <td class="font-medium text-right"><?= rupiah(max(0, (float) $row['total'] - (float) $row['paid_amount'])) ?></td>
            </tr>
        </table>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Item Tagihan</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="w-1/4">Jenis</th>
                        <th>Deskripsi</th>
                        <th class="text-right w-1/6">Qty</th>
                        <th class="text-right w-1/5">Harga Satuan</th>
                        <th class="text-right w-1/5">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td class="text-slate-600"><?= esc(ucfirst($it['item_type'])) ?></td>
                        <td><?= esc($it['description']) ?></td>
                        <td class="text-right"><?= number_format((float) $it['qty'], 2, ',', '.') ?></td>
                        <td class="text-right"><?= rupiah($it['unit_price']) ?></td>
                        <td class="text-right font-medium"><?= rupiah($it['amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Pembayaran</h3>
        <?php if ($payments): ?>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nomor</th>
                        <th class="text-right">Jumlah</th>
                        <th>Metode</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Diverifikasi Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= tanggal_id($p['paid_at'], true) ?></td>
                        <td class="font-mono text-xs"><?= esc($p['payment_number']) ?></td>
                        <td class="text-right"><?= rupiah($p['amount']) ?></td>
                        <td><?= esc(ucfirst($p['method'])) ?></td>
                        <td class="text-center"><?= badge('payment', $p['status']) ?></td>
                        <td class="text-right text-xs"><?= esc($p['verifier_name'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-sm text-slate-500 italic">Belum ada pembayaran.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
