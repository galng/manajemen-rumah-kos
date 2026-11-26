<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Detail Tipe Kamar</h1>
        <p class="mt-1 text-sm text-slate-500"><?= esc($row['name'] ?? '') ?></p>
    </div>
    <a href="/manager/room-types" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Tipe</h3>
            <table class="w-full text-left text-sm divide-y divide-neutral-200">
                <tr><td class="w-1/3 py-2 text-slate-500">Nama Tipe</td><td class="py-2 font-medium"><?= esc($row['name']) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Harga Sewa / Bulan</td><td class="py-2 font-medium"><?= rupiah($row['price_monthly']) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Harga / Tahun</td><td class="py-2 font-medium"><?= $row['price_yearly'] ? rupiah($row['price_yearly']) : '<span class="text-slate-400">-</span>' ?></td></tr>
                <tr><td class="py-2 text-slate-500">Ukuran</td><td class="py-2 font-medium"><?= $row['size_m2'] ? number_format((float) $row['size_m2'], 2, ',', '.') . ' m²' : '<span class="text-slate-400">-</span>' ?></td></tr>
                <tr><td class="py-2 text-slate-500">Kapasitas</td><td class="py-2 font-medium"><?= esc($row['capacity']) ?> orang</td></tr>
                <tr><td class="py-2 text-slate-500">Deposit Default</td><td class="py-2 font-medium"><?= rupiah($row['deposit_default']) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Deskripsi</td><td class="py-2 font-medium"><?= nl2br(esc($row['description'] ?? '-')) ?></td></tr>
                <tr><td class="py-2 text-slate-500">Jumlah Kamar</td><td class="py-2 font-medium"><?= (int) ($row['room_count'] ?? 0) ?> kamar</td></tr>
            </table>
        </div>
    </div>

    <div class="lg:col-span-1">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Fasilitas Standar</h3>
            <?php if (! empty($row['facilities'])): ?>
                <div class="space-y-2">
                    <?php foreach ($row['facilities'] as $f): ?>
                        <div class="flex items-center gap-2 p-2 bg-neutral-50 rounded border border-neutral-100">
                            <span class="text-neutral-400"><?= esc($f['icon'] ?? '') ?></span>
                            <span class="text-sm font-medium"><?= esc($f['name']) ?></span>
                            <span class="ml-auto text-xs text-slate-400">[<?= esc(ucfirst($f['category'])) ?>]</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-xs text-slate-400 italic">Belum ada fasilitas standar.</p>
            <?php endif; ?>
        </div>

        <div class="mt-4 card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Aksi</h3>
            <div class="space-y-2">
                <button class="btn-primary w-full js-edit" data-url="/manager/room-types/<?= (int) $row['id'] ?>/edit" data-title="Ubah Tipe Kamar">
                    Ubah Tipe Kamar
                </button>
                <a href="#" class="action-post btn-error w-full" data-confirm="Hapus tipe kamar ini?" data-danger="1">
                    Hapus Tipe Kamar
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (! empty($row['rooms'])): ?>
    <div class="mt-6">
        <div class="card overflow-hidden">
            <div class="card-header p-4 border-b">
                <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide">Kamar dengan Tipe Ini</h3>
            </div>
            <div class="overflow-x-auto p-4">
                <table class="table-base w-full text-sm">
                    <thead>
                        <tr><th>Nomor Kamar</th><th class="text-center">Lantai</th><th class="text-right">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($row['rooms'] as $rm): ?>
                            <tr>
                                <td class="font-medium"><?= esc($rm['room_number']) ?></td>
                                <td class="text-center"><?= $rm['floor'] ? 'L' . (int) $rm['floor'] : '-' ?></td>
                                <td class="text-right"><?= badge('room', $rm['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
