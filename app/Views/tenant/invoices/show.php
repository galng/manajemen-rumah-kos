<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Tagihan <?= esc($invoice['invoice_number']) ?></h1>
        <p class="text-sm text-slate-500">Detail tagihan dan riwayat pembayaran.</p>
    </div>
    <div class="flex gap-2">
        <a href="/tenant/invoices" class="btn-secondary">← Kembali</a>
        <a href="/tenant/invoices/<?= $invoice['id'] ?>/pdf" target="_blank" class="btn-secondary">PDF</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Tagihan</h3>
            <table class="w-full text-left text-sm space-y-2">
                <tr><td class="w-1/3 text-slate-500">Nomor</td><td class="font-medium font-mono"><?= esc($invoice['invoice_number']) ?></td></tr>
                <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($room['room_number'] ?? '-') ?></td></tr>
                <tr><td class="text-slate-500">Periode</td><td class="font-medium"><?= esc(terbilang_bulan((int) $invoice['period_month']) . ' ' . $invoice['period_year']) ?></td></tr>
                <tr><td class="text-slate-500">Terbit</td><td class="font-medium"><?= tanggal_id($invoice['issue_date']) ?></td></tr>
                <tr><td class="text-slate-500">Jatuh Tempo</td><td class="font-medium"><?= tanggal_id($invoice['due_date']) ?></td></tr>
                <tr><td class="text-slate-500">Sumber</td><td class="font-medium"><?= esc(ucfirst($invoice['source'])) ?></td></tr>
                <tr><td class="text-slate-500">Status</td><td><?= badge('invoice', $invoice['status']) ?></td></tr>
            </table>
        </div>

        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Ringkasan Biaya</h3>
            <table class="w-full text-left text-sm space-y-2">
                <tr><td class="w-1/3 text-slate-500">Total</td><td class="font-medium text-right text-blue-700"><?= rupiah($invoice['total']) ?></td></tr>
                <tr><td class="text-slate-500">Terbayar</td><td class="font-medium text-right"><?= rupiah($invoice['paid_amount']) ?></td></tr>
                <tr class="font-bold border-t border-slate-200 pt-2"><td class="text-slate-500">Sisa</td>
                    <td class="font-medium text-right"><?= $sisa > 0 ? '<span class="text-red-600">' . rupiah($sisa) . '</span>' : '<span class="text-emerald-600">Lunas</span>' ?></td>
                </tr>
            </table>
        </div>

        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Item Tagihan</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr><th class="w-1/4">Jenis</th><th>Deskripsi</th><th class="text-right w-1/6">Qty</th><th class="text-right w-1/5">Harga Satuan</th><th class="text-right w-1/5">Jumlah</th></tr>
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

        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Pembayaran</h3>
            <?php if ($payments): ?>
                <table class="w-full text-left text-sm space-y-1">
                    <?php foreach ($payments as $p): ?>
                    <div class="flex items-center justify-between py-2 border-b border-slate-50 last:border-0">
                        <div>
                            <div class="text-sm font-medium"><?= esc($p['payment_number']) ?></div>
                            <div class="text-xs text-slate-500"><?= tanggal_id($p['paid_at'], true) ?> · <?= esc(ucfirst($p['method'])) ?></div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-semibold"><?= rupiah($p['amount']) ?></div>
                            <div class="text-xs"><?= badge('payment', $p['status']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p class="text-sm text-slate-500 italic">Belum ada pembayaran.</p>
            <?php endif; ?>
        </div>

        <?php if ($canPay): ?>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Bayar Sekarang</h3>
                <p class="text-sm text-slate-500 mb-4">Sisa tagihan: <span class="font-bold text-red-600"><?= rupiah($sisa) ?></span></p>
                <form class="ajax-form" method="post" action="/tenant/payments" enctype="multipart/form-data">
                    <input type="hidden" name="invoice_id" value="<?= (int) $invoice['id'] ?>">
                    <div class="mb-4">
                        <label class="label">Nominal</label>
                        <input class="input" type="number" name="amount" value="<?= number_format($sisa, 0, ',', '.') ?>" min="0" step="0.01" required>
                    </div>
                    <div class="mb-4">
                        <label class="label">Metode</label>
                        <select class="input" name="method" required>
                            <option value="transfer">Transfer</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="tunai">Tunai</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="label">Bukti Transfer (opsional)</label>
                        <input class="input" type="file" name="proof_file" accept="image/*,application/pdf">
                    </div>
                    <div class="mb-4">
                        <label class="label">Catatan</label>
                        <textarea class="input" name="notes" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Ajukan Pembayaran</button>
                </form>
            </div>
        <?php elseif ($invoice['status'] === 'lunas'): ?>
            <div class="card p-4 bg-emerald-50 rounded border border-emerald-100">
                <p class="text-sm text-emerald-700"><strong>Tagihan sudah lunas.</strong> Terima kasih telah melunasi pembayaran.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="lg:col-span-1">
        <div class="card p-4 sticky top-24">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Ringkasan</h3>
            <table class="w-full text-left text-sm space-y-2">
                <tr><td class="w-1/2 text-slate-500">Total Tagihan</td><td class="text-right font-medium"><?= rupiah($invoice['total']) ?></td></tr>
                <tr><td class="text-slate-500">Sudah Dibayar</td><td class="text-right font-medium"><?= rupiah($invoice['paid_amount']) ?></td></tr>
                <tr><td class="text-slate-500">Sisa Harus Dibayar</td>
                    <td class="text-right font-bold text-red-600"><?= rupiah($sisa) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
