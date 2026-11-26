<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Perawatan</h1>
        <p class="mt-1 text-sm text-slate-500">Detail jadwal dan biaya perawatan.</p>
    </div>
    <a href="/manager/maintenance" class="btn-secondary">← Kembali</a>
</div>

<div class="card p-5">
    <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Detail Perawatan</h3>
    <table class="w-full text-left text-sm">
        <tr><td class="w-1/3 text-slate-500">Judul</td><td class="font-medium"><?= esc($row['title'] ?? $row['type']) ?></td></tr>
        <tr><td class="text-slate-500">Tipe</td><td class="font-medium"><?= esc(ucfirst($row['type'])) ?></td></tr>
        <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number'] ?? '-') ?></td></tr>
        <tr><td class="text-slate-500">Tanggal Terjadwal</td><td class="font-medium"><?= tanggal_id($row['scheduled_date']) ?></td></tr>
        <tr><td class="text-slate-500">Tanggal Selesai</td>
            <td class="font-medium"><?= $row['completed_date'] ? tanggal_id($row['completed_date']) : '-' ?></td>
        </tr>
        <tr><td class="text-slate-500">Teknisi</td><td class="font-medium"><?= esc($row['technician']) ?></td></tr>
        <tr><td class="text-slate-500">Biaya</td><td class="font-medium text-right"><?= rupiah($row['cost']) ?></td></tr>
        <tr><td class="text-slate-500">Status</td>
            <td><?= badge('complaint', $row['status'] === 'selesai' ? 'selesai' : ($row['status'] === 'dikerjakan' ? 'diproses' : 'baru')) ?></td>
        </tr>
    </table>
</div>

<?= $this->endSection() ?>
