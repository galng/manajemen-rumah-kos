<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Detail Pembayaran</h1>
        <p class="mt-1 text-sm text-slate-500">Bukti, verifikasi, dan riwayat transaksi.</p>
    </div>
    <a href="/manager/payments" class="btn-secondary">← Kembali</a>
    <?php if (! empty($row['proof_file'])): ?>
        <a href="<?= site_url('files/payments/' . esc($row['proof_file'])) ?>" target="_blank" class="btn-secondary">Lihat Bukti</a>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Pembayaran</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nomor</td><td class="font-medium font-mono"><?= esc($row['payment_number']) ?></td></tr>
            <tr><td class="text-slate-500">Penghuni</td><td class="font-medium"><?= esc($row['tenant_name']) ?></td></tr>
            <tr><td class="text-slate-500">Tagihan</td><td class="font-medium"><?= esc($row['invoice_number']) ?></td></tr>
            <tr><td class="text-slate-500">Jumlah</td><td class="font-medium text-right"><?= rupiah($row['amount']) ?></td></tr>
            <tr><td class="text-slate-500">Metode</td><td class="font-medium"><?= esc(ucfirst($row['method'])) ?></td></tr>
            <tr><td class="text-slate-500">Tanggal</td><td class="font-medium"><?= tanggal_id($row['paid_at'], true) ?></td></tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('payment', $row['status']) ?></td>
            </tr>
        </table>
        <?php if ($row['notes']): ?>
            <div class="mt-3 p-3 bg-slate-50 rounded border border-slate-100 text-sm text-slate-700">
                <?= nl2br(esc($row['notes'])) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Verifikasi</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Diverifikasi Oleh</td><td class="font-medium"><?= esc($verifier['name'] ?? '-') ?></td></tr>
            <tr><td class="text-slate-500">Waktu Verifikasi</td>
                <td class="font-medium"><?= $row['verified_at'] ? tanggal_id($row['verified_at'], true) : '-' ?></td>
            </tr>
        </table>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Bukti Pembayaran</h3>
        <?php if ($proofUrl): ?>
            <div class="flex flex-col gap-2">
                <img src="<?= esc($proofUrl) ?>" alt="Bukti pembayaran"
                    class="max-w-md max-h-64 object-contain rounded border border-slate-200 bg-white p-2">
                <a href="<?= esc($proofUrl) ?>" target="_blank" class="text-sm text-primary-600 hover:underline">Buka berkas penuh</a>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-500 italic">Tidak ada bukti berkas.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
