<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="<?= site_url('admin/properties') ?>" class="text-sm font-medium text-primary-600 hover:text-primary-700">← Kembali ke daftar</a>
        <h1 class="mt-2 text-xl font-bold text-slate-800 lg:text-2xl">
            <span class="font-mono text-base text-slate-400"><?= esc($row['code']) ?></span> <?= esc($row['name']) ?>
        </h1>
        <p class="mt-1 text-sm text-slate-500"><?= esc(trim(($row['address'] ?? '') . ' ' . ($row['city'] ?? ''), ', ')) ?: '—' ?> · <?= esc($row['phone'] ?? '-') ?></p>
    </div>
    <div class="flex gap-2">
        <a href="<?= site_url('admin/properties/' . $row['id'] . '/edit') ?>" class="btn-secondary">Ubah</a>
        <form method="post" action="<?= site_url('admin/properties/' . $row['id']) ?>" class="inline js-delete-form">
            <?= csrf_field() ?>
            <input type="hidden" name="_method" value="DELETE">
            <button type="submit" class="btn-danger">Hapus</button>
        </form>
    </div>
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="stat-card"><div><p class="text-sm text-slate-500">Total Kamar</p><p class="mt-1 text-2xl font-bold text-slate-800"><?= (int) $row['room_count'] ?></p></div></div>
    <div class="stat-card"><div><p class="text-sm text-slate-500">Terisi</p><p class="mt-1 text-2xl font-bold text-blue-600"><?= (int) $row['filled'] ?></p></div></div>
    <div class="stat-card"><div><p class="text-sm text-slate-500">Penghuni Aktif</p><p class="mt-1 text-2xl font-bold text-emerald-600"><?= (int) $row['tenant_count'] ?></p></div></div>
    <div class="stat-card"><div><p class="text-sm text-slate-500">Tipe Kamar</p><p class="mt-1 text-2xl font-bold text-slate-800"><?= (int) $row['type_count'] ?></p></div></div>
</div>

<div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="card p-5">
        <h2 class="mb-4 font-semibold text-slate-700">Tipe Kamar</h2>
        <table class="table-base">
            <thead><tr><th>Nama</th><th>Harga/bln</th><th>Kamar</th></tr></thead>
            <tbody>
                <?php foreach ($row['room_types'] as $t): ?>
                <tr>
                    <td><?= esc($t['name']) ?></td>
                    <td><?= rupiah($t['price_monthly']) ?></td>
                    <td><?= (int) $t['room_count'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if ($row['room_types'] === []): ?>
                <tr><td colspan="3" class="py-6 text-center text-slate-400">Belum ada tipe kamar.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card p-5">
        <h2 class="mb-4 font-semibold text-slate-700">Pengelola Bertanggung Jawab</h2>
        <ul class="space-y-2">
            <?php foreach ($row['managers'] as $m): ?>
            <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                <span class="text-sm font-medium text-slate-700"><?= esc($m['name']) ?></span>
                <span class="text-xs text-slate-500"><?= esc($m['email']) ?></span>
            </li>
            <?php endforeach; ?>
            <?php if ($row['managers'] === []): ?>
            <li class="py-6 text-center text-sm text-slate-400">Belum ada pengelola yang ditugaskan.</li>
            <?php endif; ?>
        </ul>

        <h3 class="mb-2 mt-6 font-semibold text-slate-700">Pengaturan Penagihan</h3>
        <dl class="space-y-1 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Jatuh tempo</dt><dd class="font-medium">Tanggal <?= (int) $row['invoice_due_day'] ?> tiap bulan</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Denda</dt>
                <dd class="font-medium">
                    <?php if ($row['late_fee_type'] === 'none'): ?>Tidak ada denda
                    <?php elseif ($row['late_fee_type'] === 'flat'): ?><?= rupiah($row['late_fee_value']) ?> / tagihan
                    <?php else: ?><?= esc($row['late_fee_value']) ?>% dari tagihan
                    <?php endif; ?>
                </dd>
            </div>
            <div class="flex justify-between"><dt class="text-slate-500">Status</dt>
                <dd><?= $row['is_active'] ? badge('room', 'tersedia') : '<span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Nonaktif</span>' ?></dd>
            </div>
        </dl>
    </div>
</div>

<?php if (! empty($row['bank_info'])): ?>
<div class="card mt-4 p-5">
    <h2 class="mb-2 font-semibold text-slate-700">Rekening Pembayaran</h2>
    <p class="whitespace-pre-line text-sm text-slate-600"><?= esc($row['bank_info']) ?></p>
</div>
<?php endif; ?>

<?php if (! empty($row['rules'])): ?>
<div class="card mt-4 p-5">
    <h2 class="mb-2 font-semibold text-slate-700">Tata Tertib</h2>
    <p class="whitespace-pre-line text-sm text-slate-600"><?= esc($row['rules']) ?></p>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
