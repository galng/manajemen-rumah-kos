<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Fasilitas</h1>
        <p class="mt-1 text-sm text-slate-500">Detail fasilitas.</p>
    </div>
    <a href="/manager/facilities" class="btn-secondary">← Kembali</a>
</div>

<div class="card p-5">
    <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Detail Fasilitas</h3>
    <table class="w-full text-left text-sm">
        <tr><td class="w-1/3 text-slate-500">Nama</td><td class="font-medium"><?= esc($row['name']) ?></td></tr>
        <tr><td class="text-slate-500">Kategori</td><td class="font-medium"><?= esc(ucfirst($row['category'])) ?></td></tr>
        <tr><td class="text-slate-500">Icon</td><td class="font-medium"><?= esc($row['icon']) ?></td></tr>
    </table>
</div>

<?= $this->endSection() ?>
