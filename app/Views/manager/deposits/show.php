<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Deposit <?= esc($row['contract_number']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Detail dana jaminan dan riwayat penanganan.</p>
    </div>
    <a href="/manager/deposits" class="btn-secondary">← Kembali</a>
    <a href="/manager/deposits/<?= $row['id'] ?>/pdf" target="_blank" class="btn-secondary">PDF Berita Acara</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Deposit</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Kontrak</td><td class="font-medium font-mono"><?= esc($row['contract_number']) ?></td></tr>
            <tr><td class="text-slate-500">Penghuni</td><td class="font-medium"><?= esc($row['tenant_name']) ?></td></tr>
            <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number']) ?></td></tr>
            <tr><td class="text-slate-500">Jumlah Deposit</td><td class="font-medium text-right"><?= rupiah($row['amount']) ?></td></tr>
            <tr><td class="text-slate-500">Terima Pada</td><td class="font-medium"><?= $row['received_at'] ? tanggal_id($row['received_at']) : '-' ?></td></tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('deposit', $row['status']) ?></td>
            </tr>
        </table>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Perhitungan</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Potongan</td><td class="font-medium text-right"><?= rupiah($row['deduction_amount']) ?></td></tr>
            <tr><td class="text-slate-500">Dikembalikan</td><td class="font-medium text-right"><?= rupiah($row['refund_amount']) ?></td></tr>
            <tr><td class="text-slate-500">Sisa Ditahan</td>
                <td class="font-medium text-right"><?= rupiah(max(0, (float) $row['amount'] - (float) $row['deduction_amount'] - (float) $row['refund_amount'])) ?></td>
            </tr>
            <?php if ($row['deduction_reason']): ?>
                <tr><td class="text-slate-500">Alasan Potongan</td>
                    <td class="text-sm text-slate-700"><?= nl2br(esc($row['deduction_reason'])) ?></td>
                </tr>
            <?php endif; ?>
            <tr><td class="text-slate-500">Refund Pada</td><td class="font-medium"><?= $row['refunded_at'] ? tanggal_id($row['refunded_at']) : '-' ?></td></tr>
        </table>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Aksi</h3>
        <div class="space-y-2">
            <?php if ($row['status'] === 'belum_dibayar'): ?>
                <button class="action-post w-full btn-primary text-left" href="/manager/deposits/<?= $row['id'] ?>/receive"
                    data-confirm="Terima deposit ini?">Terima Deposit</button>
            <?php endif; ?>
            <?php if (in_array($row['status'], ['ditahan', 'dikembalikan_sebagian'], true)): ?>
                <button class="btn-primary js-modal text-left" data-title="Potong Deposit"
                    data-url="/manager/deposits/<?= $row['id'] ?>/deduct">Potong Deposit</button>
                <button class="btn-primary js-modal text-left" data-title="Kembalikan Deposit"
                    data-url="/manager/deposits/<?= $row['id'] ?>/refund">Kembalikan Deposit</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
