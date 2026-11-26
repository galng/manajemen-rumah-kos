<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Pengeluaran</h1>
        <p class="mt-1 text-sm text-slate-500">Detail catatan pengeluaran.</p>
    </div>
    <a href="/manager/expenses" class="btn-secondary">← Kembali</a>
    <?php if (! empty($row['receipt_file'])): ?>
        <a href="<?= site_url('files/expenses/' . esc($row['receipt_file'])) ?>" target="_blank" class="btn-secondary">Lihat Nota</a>
    <?php endif; ?>
</div>

<div class="card p-5">
    <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Detail Pengeluaran</h3>
    <table class="w-full text-left text-sm">
        <tr><td class="w-1/3 text-slate-500">Tanggal</td><td class="font-medium"><?= tanggal_id($row['expense_date']) ?></td></tr>
        <tr><td class="text-slate-500">Kategori</td><td class="font-medium"><?= esc($row['category_name']) ?></td></tr>
        <tr><td class="text-slate-500">Deskripsi</td><td class="font-medium"><?= esc($row['description']) ?></td></tr>
        <tr><td class="text-slate-500">Vendor</td><td class="font-medium"><?= esc($row['vendor']) ?></td></tr>
        <tr><td class="text-slate-500">Jumlah</td><td class="font-medium text-right"><?= rupiah($row['amount']) ?></td></tr>
    </table>
</div>

<?= $this->endSection() ?>
