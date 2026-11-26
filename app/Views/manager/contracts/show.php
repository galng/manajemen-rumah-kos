<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Detail Kontrak</h1>
        <p class="mt-1 text-sm text-slate-500"><?= esc($contract['contract_number'] ?? '') ?></p>
    </div>
    <a href="/manager/contracts" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Ringkasan -->
    <div class="lg:col-span-1">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Ringkasan</h3>
            <table class="w-full text-left text-sm divide-y divide-neutral-200">
                <tr><td class="w-full py-2 text-slate-500">Nomor Kontrak</td><td class="py-2 font-mono text-sm font-semibold"><?= esc($contract['contract_number'] ?? '-') ?></td></tr>
                <tr><td class="py-2 text-slate-500">Penghuni</td><td class="py-2 font-medium"><?= esc($contract['tenant_name'] ?? '-') ?></td></tr>
                <tr><td class="py-2 text-slate-500">Kamar</td><td class="py-2 font-medium"><?= esc($contract['room_number'] ?? '-') ?></td></tr>
                <tr><td class="py-2 text-slate-500">Tipe Sewa</td><td class="py-2 font-medium"><?= esc(ucfirst($contract['type'] ?? '-')) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Periode</td><td class="py-2 font-medium"><?= tanggal_id($contract['start_date'] ?? '-') . ' — ' . tanggal_id($contract['end_date'] ?? '-') ?></td></tr>
                <tr><td class="py-2 text-slate-500">Sewa / Bulan</td><td class="py-2 font-medium text-right"><?= rupiah($contract['rent_amount'] ?? 0) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Deposit</td><td class="py-2 font-medium text-right"><?= rupiah($contract['deposit_amount'] ?? 0) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Status</td><td class="py-2"><?= badge('contract', $contract['status'] ?? 'draft') ?></td></tr>
            </table>
        </div>

        <div class="mt-4 card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Aksi</h3>
            <div class="space-y-2">
                <?php if ($contract['status'] === 'draft'): ?>
                    <button class="btn-primary w-full js-edit" data-url="/manager/contracts/<?= (int) $contract['id'] ?>/edit" data-title="Ubah Kontrak">
                        Ubah Kontrak
                    </button>
                <?php endif; ?>
                <a href="#" class="action-post btn-error w-full" data-confirm="Batalkan kontrak ini?" data-danger="1">
                    Batalkan Kontrak
                </a>
            </div>
        </div>
    </div>

    <!-- Detail -->
    <div class="lg:col-span-3">
        <div class="card overflow-hidden">
            <div class="card-header p-4 border-b">
                <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide">Biaya Tambahan (Contract Services)</h3>
            </div>
            <div class="overflow-x-auto p-4">
                <?php if (! empty($services)): ?>
                    <table class="table-base w-full text-sm">
                        <thead><tr><th>Biaya</th><th class="text-right">Jumlah / Bln</th><th class="text-center">Berulang</th></tr></thead>
                        <tbody>
                            <?php foreach ($services as $s): ?>
                                <tr>
                                    <td class="font-medium"><?= esc($s['name']) ?></td>
                                    <td class="text-right"><?= rupiah((float) $s['amount']) ?></td>
                                    <td class="text-center"><?= $s['is_recurring'] ? 'Ya' : 'Tidak' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-xs text-slate-400 italic p-4 text-center">Tidak ada biaya tambahan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Deposit -->
<?php if ($deposit): ?>
    <div class="mt-6 card overflow-hidden">
        <div class="card-header p-4 border-b">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide">Deposit</h3>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <span class="text-slate-500 block text-xs uppercase">Jumlah Deposit</span>
                    <div class="font-medium"><?= rupiah((float) $deposit['amount']) ?></div>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase">Status</span>
                    <div class="font-medium"><?= badge('deposit', $deposit['status']) ?></div>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase">Potongan</span>
                    <div class="font-medium"><?= rupiah((float) $deposit['deduction_amount']) ?></div>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase">Refund</span>
                    <div class="font-medium"><?= rupiah((float) $deposit['refund_amount']) ?></div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Tagihan -->
<?php if (! empty($invoices)): ?>
    <div class="mt-6 card overflow-hidden">
        <div class="card-header p-4 border-b">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide">Tagihan Terkait</h3>
        </div>
        <div class="overflow-x-auto p-4">
            <table class="table-base w-full text-sm">
                <thead><tr><th>Nomor Tagihan</th><th class="text-center">Periode</th><th class="text-right">Total</th><th class="text-right">Terbayar</th><th class="text-center">Status</th></tr></thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td class="font-medium"><?= esc($inv['invoice_number']) ?></td>
                            <td class="text-center"><?= terbilang_bulan((int) $inv['period_month']) . ' ' . $inv['period_year'] ?></td>
                            <td class="text-right"><?= rupiah((float) $inv['total']) ?></td>
                            <td class="text-right"><?= rupiah((float) $inv['paid_amount']) ?></td>
                            <td class="text-center"><?= badge('invoice', $inv['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
