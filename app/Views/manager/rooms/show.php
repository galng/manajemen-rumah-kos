<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Kamar <?= esc($row['room_number']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Detail kamar, tipe, dan kontrak yang menghuninya.</p>
    </div>
    <a href="/manager/rooms" class="btn-secondary">← Kembali ke daftar</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Kamar</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nomor</td><td class="font-medium"><?= esc($row['room_number']) ?></td></tr>
            <tr><td class="text-slate-500">Lantai</td><td class="font-medium"><?= (int) $row['floor'] ?></td></tr>
            <tr><td class="text-slate-500">Tipe</td><td class="font-medium"><?= esc($row['room_type_name'] ?? '-') ?></td></tr>
            <tr><td class="text-slate-500">Ukuran</td><td class="font-medium"><?= $row['size_m2'] ? (float) $row['size_m2'] . ' m²' : '-' ?></td></tr>
            <tr><td class="text-slate-500">Kapasitas</td><td class="font-medium"><?= $row['capacity'] ?? '-' ?> orang</td></tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('room', $row['status']) ?></td>
            </tr>
            <tr><td class="text-slate-500">Harga sewa/bln</td>
                <td class="font-medium text-right"><?= rupiah($row['price_override'] ?? $row['price_monthly']) ?></td>
            </tr>
        </table>
        <?php if (! empty($row['notes'])): ?>
            <div class="mt-4 p-3 bg-slate-50 rounded border border-slate-100 text-sm text-slate-700">
                <?= nl2br(esc($row['notes'])) ?>
            </div>
        <?php endif; ?>
        <?php if (! empty($row['photo'])): ?>
            <div class="mt-4">
                <img src="<?= site_url('files/rooms/' . esc($row['photo'])) ?>" alt="Foto kamar"
                    class="w-full h-40 object-cover rounded border border-slate-200">
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Tipe & Fasilitas</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Harga bulanan</td><td class="font-medium text-right"><?= rupiah($row['price_monthly']) ?></td></tr>
            <tr><td class="text-slate-500">Harga tahunan</td>
                <td class="font-medium text-right"><?= $row['price_yearly'] ? rupiah($row['price_yearly']) : '-' ?></td>
            </tr>
            <tr><td class="text-slate-500">Deposit default</td><td class="font-medium text-right"><?= rupiah($row['deposit_default']) ?></td></tr>
        </table>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Kontrak Aktif</h3>
        <?php if ($contract): ?>
            <table class="w-full text-left text-sm">
                <tr><td class="w-1/3 text-slate-500">Nomor Kontrak</td><td class="font-medium"><?= esc($contract['contract_number']) ?></td></tr>
                <tr><td class="text-slate-500">Penghuni</td><td class="font-medium"><?= esc($contract['tenant_name']) ?></td></tr>
                <tr><td class="text-slate-500">Telepon</td><td class="font-medium"><?= esc($contract['tenant_phone']) ?></td></tr>
                <tr><td class="text-slate-500">Periode</td>
                    <td class="font-medium"><?= tanggal_id($contract['start_date']) ?> – <?= tanggal_id($contract['end_date']) ?></td>
                </tr>
                <tr><td class="text-slate-500">Sewa/bln</td><td class="font-medium text-right"><?= rupiah($contract['rent_amount']) ?></td></tr>
                <tr><td class="text-slate-500">Status</td>
                    <td><?= badge('contract', $contract['status']) ?></td>
                </tr>
            </table>
        <?php else: ?>
            <p class="text-sm text-slate-500 italic">Belum ada kontrak aktif pada kamar ini.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
