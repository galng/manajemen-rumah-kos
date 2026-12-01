<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6">
    <a href="<?= site_url('admin/licenses') ?>" class="text-sm font-medium text-primary-600 hover:text-primary-700">← Kembali ke daftar lisensi</a>
    <h1 class="mt-2 text-xl font-bold text-slate-800 lg:text-2xl">Ubah Lisensi</h1>
    <p class="mt-1 font-mono text-sm text-slate-500"><?= esc($row['license_key']) ?></p>
</div>

<form class="ajax-form card max-w-3xl p-6" method="post"
      action="<?= site_url('admin/licenses/' . $row['id']) ?>">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label class="label">Nama Pelanggan <span class="text-red-500">*</span></label>
            <input class="input" type="text" name="customer_name" required maxlength="120"
                   value="<?= esc($row['customer_name'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Email Pembeli</label>
            <input class="input" type="email" name="customer_email" maxlength="160"
                   value="<?= esc($row['customer_email'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Berlaku Sampai</label>
            <input class="input" type="datetime-local" name="expires_at"
                   value="<?= $row['expires_at'] !== null ? date('Y-m-d\TH:i', strtotime($row['expires_at'])) : '' ?>">
            <p class="mt-1 text-xs text-slate-500">Kosongkan untuk selamanya.</p>
        </div>
        <div>
            <label class="label">Status</label>
            <input class="input bg-slate-50" type="text" value="<?= esc($row['status']) ?>" disabled>
        </div>
        <div class="md:col-span-2">
            <label class="label">Catatan</label>
            <input class="input" type="text" name="notes" maxlength="255"
                   value="<?= esc($row['notes'] ?? '') ?>" placeholder="No. invoice pembayaran, kesepakatan, dst.">
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-2">
        <a href="<?= site_url('admin/licenses') ?>" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">Simpan</button>
    </div>
</form>

<?= $this->endSection() ?>
