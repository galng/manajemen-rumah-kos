<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Kontrak & Deposit</h1>
        <p class="text-sm text-slate-500">Detail kontrak sewa dan dana jaminan Anda.</p>
    </div>
</div>

<?php if ($contracts === []): ?>
    <div class="card p-8 text-center">
        <p class="text-sm text-slate-500 italic">Belum ada kontrak.</p>
    </div>
<?php else: ?>
    <div class="space-y-4">
        <?php foreach ($contracts as $c):
            $dep = $deposits[(int) $c['id']] ?? null;
            $sisaDeposit = $dep ? max(0, (float) $dep['amount'] - (float) $dep['deduction_amount'] - (float) $dep['refund_amount']) : 0;
        ?>
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800"><?= esc($c['contract_number']) ?></h3>
                        <p class="text-xs text-slate-500">Kamar <?= esc($c['room_number']) ?> · <?= esc($c['room_type_name']) ?></p>
                    </div>
                    <span><?= badge('contract', $c['status']) ?></span>
                </div>
            </div>
            <div class="overflow-x-auto p-4">
                <table class="w-full text-left text-sm space-y-2">
                    <tr><td class="w-1/3 text-slate-500">Tipe</td><td class="font-medium"><?= esc(ucfirst($c['type'])) ?></td></tr>
                    <tr><td class="text-slate-500">Sewa/bln</td><td class="font-medium text-right"><?= rupiah($c['rent_amount']) ?></td></tr>
                    <tr><td class="text-slate-500">Mulai</td><td class="font-medium"><?= tanggal_id($c['start_date']) ?></td></tr>
                    <tr><td class="text-slate-500">Berakhir</td><td class="font-medium"><?= tanggal_id($c['end_date']) ?></td></tr>
                    <tr><td class="text-slate-500">Deposit</td>
                        <td class="font-medium text-right"><?= $dep ? rupiah($dep['amount']) : '-' ?></td>
                    </tr>
                    <tr><td class="text-slate-500">Sisa Deposit</td>
                        <td class="font-medium text-right"><?= $dep ? rupiah($sisaDeposit) : '-' ?></td>
                    </tr>
                </table>
            </div>
            <div class="p-3 border-t border-slate-100">
                <a href="/tenant/contracts/<?= $c['id'] ?>/pdf" target="_blank" class="btn-secondary text-sm w-full">Unduh PDF Kontrak</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
