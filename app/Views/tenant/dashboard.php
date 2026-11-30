<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<?php if ($tenant === []): ?>
    <div class="p-4 text-center">
        <div class="card p-6">
            <h2 class="text-lg font-bold text-slate-800 mb-2">Belum ada data penghuni</h2>
            <p class="text-sm text-slate-500 mb-4">Akun Anda belum terhubung ke data penyewa. Hubungi pengelola.</p>
        </div>
    </div>
<?php return; ?>
<?php endif; ?>

<!-- Ringkasan -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kamar</p>
        <p class="mt-1 text-lg font-bold text-slate-800"><?= esc($room['room_number'] ?? '-') ?></p>
        <p class="text-xs text-slate-500"><?= esc($roomType['name'] ?? '-') ?></p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tagihan Belum Lunas</p>
        <p class="mt-1 text-lg font-bold text-red-600"><?= rupiah($totalSisa) ?></p>
        <p class="text-xs text-slate-500"><?= count($unpaid) ?> tagihan</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sisa Kontrak</p>
        <p class="mt-1 text-lg font-bold text-slate-800"><?= $daysLeft !== null ? $daysLeft . ' hari' : '-' ?></p>
        <p class="text-xs text-slate-500"><?= esc(ucwords(str_replace('_', ' ', $contract['status'] ?? '-'))) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deposit</p>
        <p class="mt-1 text-lg font-bold text-slate-800"><?= rupiah(($deposit['amount'] ?? 0) - (($deposit['deduction_amount'] ?? 0) + ($deposit['refund_amount'] ?? 0))) ?></p>
        <p class="text-xs text-slate-500"><?= esc(ucwords(str_replace('_', ' ', $deposit['status'] ?? '-'))) ?></p>
    </div>
</div>

<!-- Tagihan belum lunas -->
<?php if ($unpaid !== []): ?>
    <div class="card mb-5">
        <div class="p-4 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-800">Tagihan Belum Lunas</h3>
        </div>
        <div class="overflow-x-auto p-4">
            <table class="table-base w-full">
                <thead>
                    <tr><th>Nomor</th><th class="text-left">Periode</th><th class="text-right">Total</th><th class="text-right">Sisa</th><th class="text-right">Jatuh Tempo</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($unpaid as $inv): ?>
                    <tr>
                        <td class="font-mono text-xs"><?= esc($inv['invoice_number']) ?></td>
                        <td><?= esc(terbilang_bulan((int) $inv['period_month']) . ' ' . $inv['period_year']) ?></td>
                        <td class="text-right"><?= rupiah($inv['total']) ?></td>
                        <td class="text-right font-semibold text-red-600"><?= rupiah(max(0, (float) $inv['total'] - (float) $inv['paid_amount'])) ?></td>
                        <td class="text-right"><?= tanggal_id($inv['due_date']) ?></td>
                        <td class="text-right">
                            <a href="/tenant/invoices/<?= $inv['id'] ?>" class="text-primary-600 hover:text-primary-800 text-xs font-semibold">Bayar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Kolom kiri: pembayaran & keluhan -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="card">
            <div class="p-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-800">Pembayaran Terbaru</h3>
            </div>
            <div class="overflow-x-auto p-4">
                <?php if ($recentPayments !== []): ?>
                    <table class="table-base w-full">
                        <thead>
                            <tr><th>Tanggal</th><th>Tagihan</th><th class="text-right">Jumlah</th><th class="text-center">Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPayments as $p): ?>
                            <tr>
                                <td class="text-sm"><?= tanggal_id($p['paid_at'], true) ?></td>
                                <td class="font-mono text-xs"><?= esc($p['invoice_number']) ?></td>
                                <td class="text-right"><?= rupiah($p['amount']) ?></td>
                                <td class="text-center"><?= badge('payment', $p['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="p-6 text-center text-sm text-slate-500">Belum ada pembayaran.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="p-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-800">Keluhan Aktif</h3>
            </div>
            <div class="overflow-x-auto p-4">
                <?php if ($openComplaints !== []): ?>
                    <table class="table-base w-full">
                        <thead>
                            <tr><th>Tiket</th><th class="text-left">Judul</th><th class="text-center">Prioritas</th><th class="text-center">Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($openComplaints as $c): ?>
                            <tr>
                                <td class="font-mono text-xs"><?= esc($c['ticket_number']) ?></td>
                                <td class="text-sm"><?= esc($c['title']) ?></td>
                                <td class="text-center"><?= badge('priority', $c['priority']) ?></td>
                                <td class="text-center"><?= badge('complaint', $c['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="p-6 text-center text-sm text-slate-500">Tidak ada keluhan aktif.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="lg:col-span-1 space-y-5">
        <div class="card p-4">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Kontrak Aktif</h3>
            <?php if ($contract): ?>
                <table class="w-full text-left text-sm space-y-2">
                    <tr><td class="w-1/3 text-slate-500">Nomor</td><td class="font-medium"><?= esc($contract['contract_number']) ?></td></tr>
                    <tr><td class="text-slate-500">Tipe</td><td class="font-medium"><?= esc(ucfirst($contract['type'])) ?></td></tr>
                    <tr><td class="text-slate-500">Sewa/bln</td><td class="font-medium text-right"><?= rupiah($contract['rent_amount']) ?></td></tr>
                    <tr><td class="text-slate-500">Mulai</td><td class="font-medium"><?= tanggal_id($contract['start_date']) ?></td></tr>
                    <tr><td class="text-slate-500">Berakhir</td><td class="font-medium"><?= tanggal_id($contract['end_date']) ?></td></tr>
                </table>
                <a href="/tenant/contracts" class="block text-sm text-primary-600 hover:underline mt-3">Lihat detail & deposit</a>
            <?php else: ?>
                <p class="text-sm text-slate-500 italic">Belum ada kontrak aktif.</p>
            <?php endif; ?>
        </div>

        <div class="card p-4">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Aksi Cepat</h3>
            <div class="space-y-2">
                <a href="/tenant/invoices" class="block btn-primary text-center">Lihat Semua Tagihan</a>
                <a href="/tenant/payments" class="block btn-secondary text-center">Riwayat Pembayaran</a>
                <a href="/tenant/complaints/create" class="block btn-secondary text-center">Buat Keluhan Baru</a>
                <a href="/tenant/profile" class="block btn-secondary text-center">Ubah Profil</a>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
