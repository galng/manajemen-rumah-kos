<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Pembayaran</h1>
        <p class="text-sm text-slate-500">Riwayat pembayaran dan kuitansi Anda.</p>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Terverifikasi</p>
        <p class="mt-1 text-lg font-bold text-emerald-600><?= rupiah($totalTerverifikasi) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Menunggu Verifikasi</p>
        <p class="mt-1 text-lg font-bold text-yellow-600><?= $menungguCount ?> pembayaran</p>
    </div>
</div>

<?php if ($payments === []): ?>
    <div class="card p-8 text-center">
        <p class="text-sm text-slate-500 italic">Belum ada pembayaran.</p>
    </div>
<?php else: ?>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto p-4">
            <table class="table-base w-full">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nomor</th>
                        <th class="text-left">Tagihan</th>
                        <th class="text-right">Jumlah</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= tanggal_id($p['paid_at'], true) ?></td>
                        <td class="font-mono text-xs"><?= esc($p['payment_number']) ?></td>
                        <td class="font-mono text-xs"><?= esc($p['invoice_number']) ?></td>
                        <td class="text-right"><?= rupiah($p['amount']) ?></td>
                        <td class="text-center"><?= badge('payment', $p['status']) ?></td>
                        <td class="text-right">
                            <?php if ($p['status'] === 'terverifikasi'): ?>
                                <a href="/tenant/payments/<?= $p['id'] ?>/receipt" target="_blank" class="text-sm text-primary-600 hover:text-primary-800 font-semibold">Kuitansi</a>
                            <?php elseif ($p['status'] === 'menunggu'): ?>
                                <span class="text-xs text-slate-500">Menunggu</span>
                            <?php else: ?>
                                <span class="text-xs text-red-600">Ditolak</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
