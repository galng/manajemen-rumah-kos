<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Penghuni <?= esc($row['full_name']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Data pribadi, NIK, dan kontrak yang diikat.</p>
    </div>
    <a href="/manager/tenants" class="btn-secondary">← Kembali ke daftar</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Identitas</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nama</td><td class="font-medium"><?= esc($row['full_name']) ?></td></tr>
            <tr><td class="text-slate-500">NIK</td><td class="font-mono font-medium"><?= esc($row['nik']) ?></td></tr>
            <tr><td class="text-slate-500">Jenis Kelamin</td><td class="font-medium"><?= ucfirst($row['gender']) ?></td></tr>
            <tr><td class="text-slate-500">Tanggal Lahir</td>
                <td class="font-medium"><?= $row['birth_date'] ? tanggal_id($row['birth_date']) : '-' ?></td>
            </tr>
            <tr><td class="text-slate-500">Telepon</td><td class="font-medium"><?= esc($row['phone']) ?></td></tr>
            <tr><td class="text-slate-500">Email</td><td class="font-medium"><?= esc($row['email']) ?></td></tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('tenant', $row['status']) ?></td>
            </tr>
        </table>
        <?php if (! empty($row['id_card_photo'])): ?>
            <div class="mt-4">
                <img src="<?= site_url('files/tenants/' . esc($row['id_card_photo'])) ?>" alt="KTP"
                    class="w-full h-32 object-cover rounded border border-slate-200">
            </div>
        <?php endif; ?>
        <?php if ($user): ?>
            <div class="mt-4 p-3 bg-blue-50 rounded border border-blue-100 text-sm text-blue-800">
                <div class="font-semibold mb-1">Akun Portal</div>
                <div><?= esc($user['email']) ?></div>
                <div class="text-xs text-slate-500 mt-1">Role: <?= esc($user['role']) ?></div>
            </div>
        <?php else: ?>
            <div class="mt-4">
                <button class="action-post btn-sm btn-primary" href="/manager/tenants/<?= $row['id'] ?>/account"
                    data-confirm="Buat akun portal untuk penghuni ini?">
                    Buat Akun Portal
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Kontak Darurat</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nama</td><td class="font-medium"><?= esc($row['emergency_name']) ?></td></tr>
            <tr><td class="text-slate-500">Telepon</td><td class="font-medium"><?= esc($row['emergency_phone']) ?></td></tr>
            <tr><td class="text-slate-500">Hubungan</td><td class="font-medium"><?= esc($row['emergency_relation']) ?></td></tr>
        </table>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Kontrak Aktif</h3>
        <?php if ($contract): ?>
            <table class="w-full text-left text-sm">
                <tr><td class="w-1/3 text-slate-500">Nomor Kontrak</td><td class="font-medium"><?= esc($contract['contract_number']) ?></td></tr>
                <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($contract['room_number']) ?></td></tr>
                <tr><td class="text-slate-500">Periode</td>
                    <td class="font-medium"><?= tanggal_id($contract['start_date']) ?> – <?= tanggal_id($contract['end_date']) ?></td>
                </tr>
                <tr><td class="text-slate-500">Sewa/bln</td><td class="font-medium text-right"><?= rupiah($contract['rent_amount']) ?></td></tr>
                <tr><td class="text-slate-500">Deposit</td><td class="font-medium text-right"><?= rupiah($contract['deposit_amount']) ?></td></tr>
                <tr><td class="text-slate-500">Status</td>
                    <td><?= badge('contract', $contract['status']) ?></td>
                </tr>
            </table>
        <?php else: ?>
            <p class="text-sm text-slate-500 italic">Belum ada kontrak aktif.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
