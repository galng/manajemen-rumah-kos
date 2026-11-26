<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Meteran <?= esc($row['room_number']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Detail pembacaan dan biaya pemakaian.</p>
    </div>
    <a href="/manager/meter-readings" class="btn-secondary">← Kembali</a>
</div>

<div class="card p-5">
    <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Pembacaan Meteran</h3>
    <table class="w-full text-left text-sm">
        <tr><td class="w-1/3 text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number']) ?></td></tr>
        <tr><td class="text-slate-500">Tipe</td><td class="font-medium"><?= esc(ucfirst($row['type'])) ?></td></tr>
        <tr><td class="text-slate-500">Periode</td><td class="font-medium"><?= ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][(int) $row['period_month'] - 1] ?> <?= $row['period_year'] ?></td></tr>
        <tr><td class="text-slate-500">Nilai Sebelumnya</td><td class="font-medium text-right"><?= number_format((float) $row['previous_value'], 2, ',', '.') ?></td></tr>
        <tr><td class="text-slate-500">Nilai Sekarang</td><td class="font-medium text-right"><?= number_format((float) $row['current_value'], 2, ',', '.') ?></td></tr>
        <tr><td class="text-slate-500">Pemakaian</td><td class="font-medium text-right"><?= number_format((float) $row['current_value'] - (float) $row['previous_value'], 2, ',', '.') ?></td></tr>
        <tr><td class="text-slate-500">Tarif / unit</td><td class="font-medium text-right">Rp<?= number_format((float) $row['rate'], 0, ',', '.') ?></td></tr>
        <tr class="font-bold border-t border-slate-200 pt-2"><td class="text-slate-500">Biaya</td><td class="font-medium text-right text-blue-700"><?= rupiah($row['amount']) ?></td></tr>
        <tr><td class="text-slate-500">Sudah Ditagihkan</td>
            <td><?= $row['invoice_id'] ? 'Ya' : 'Belum' ?></td>
        </tr>
    </table>
</div>

<?= $this->endSection() ?>
