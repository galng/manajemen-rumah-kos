<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Inventaris</h1>
        <p class="mt-1 text-sm text-slate-500">Detail barang aset dan kondisi.</p>
    </div>
    <a href="/manager/inventory" class="btn-secondary">← Kembali</a>
</div>

<div class="card p-5">
    <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Detail Inventaris</h3>
    <table class="w-full text-left text-sm">
        <tr><td class="w-1/3 text-slate-500">Kode</td><td class="font-medium font-mono"><?= esc($row['code']) ?></td></tr>
        <tr><td class="text-slate-500">Nama</td><td class="font-medium"><?= esc($row['name']) ?></td></tr>
        <tr><td class="text-slate-500">Kategori</td><td class="font-medium"><?= esc($row['category']) ?></td></tr>
        <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number'] ?? '-') ?></td></tr>
        <tr><td class="text-slate-500">Kuantitas</td><td class="font-medium text-right"><?= esc($row['quantity']) ?> <?= esc($row['unit']) ?></td></tr>
        <tr><td class="text-slate-500">Min Stok</td><td class="font-medium text-right"><?= esc($row['min_stock']) ?></td></tr>
        <tr><td class="text-slate-500">Kondisi</td>
            <td><?= badge('condition', $row['condition']) ?></td>
        </tr>
        <tr><td class="text-slate-500">Harga Beli</td><td class="font-medium text-right"><?= rupiah($row['purchase_price']) ?></td></tr>
        <tr><td class="text-slate-500">Tanggal Pembelian</td>
            <td class="font-medium"><?= $row['purchase_date'] ? tanggal_id($row['purchase_date']) : '-' ?></td>
        </tr>
    </table>
</div>

<?= $this->endSection() ?>
