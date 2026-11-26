<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Tagihan</h1>
        <p class="text-sm text-slate-500">Daftar tagihan dan status pelunasan Anda.</p>
    </div>
    <div class="text-right">
        <p class="text-sm font-semibold text-slate-800">Total Sisa</p>
        <p class="text-lg font-bold text-red-600"><?= rupiah($totalSisa) ?></p>
    </div>
</div>

<!-- Filter status -->
<div class="mb-4 flex gap-1">
    <a href="/tenant/invoices" class="px-3 py-1.5 rounded text-sm <?= $status === '' ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">Semua</a>
    <?php foreach ($statuses as $s): ?>
        <a href="/tenant/invoices?status=<?= esc($s) ?>" class="px-3 py-1.5 rounded text-sm <?= $status === $s ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>"><?= esc(ucfirst(str_replace('_', ' ', $s))) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($invoices === []): ?>
    <div class="card p-8 text-center">
        <p class="text-sm text-slate-500 italic">Belum ada tagihan.</p>
    </div>
<?php else: ?>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto p-4">
            <table class="table-base w-full">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th class="text-left">Periode</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Terbayar</th>
                        <th class="text-right">Sisa</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): 
                        $sisa = max(0, (float) $inv['total'] - (float) $inv['paid_amount']);
                    ?>
                    <tr>
                        <td class="font-mono text-xs"><?= esc($inv['invoice_number']) ?></td>
                        <td><?= esc(terbilang_bulan((int) $inv['period_month']) . ' ' . $inv['period_year']) ?></td>
                        <td class="text-right"><?= rupiah($inv['total']) ?></td>
                        <td class="text-right"><?= rupiah($inv['paid_amount']) ?></td>
                        <td class="text-right font-semibold"><?= $sisa > 0 ? '<span class="text-red-600">' . rupiah($sisa) . '</span>' : '<span class="text-emerald-600">Lunas</span>' ?></td>
                        <td class="text-center"><?= badge('invoice', $inv['status']) ?></td>
                        <td class="text-right">
                            <a href="/tenant/invoices/<?= $inv['id'] ?>" class="text-sm text-primary-600 hover:text-primary-800 font-semibold">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
