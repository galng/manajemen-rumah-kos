<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6">
    <a href="<?= site_url('admin/properties') ?>" class="text-sm font-medium text-primary-600 hover:text-primary-700">← Kembali ke daftar</a>
    <h1 class="mt-2 text-xl font-bold text-slate-800 lg:text-2xl"><?= $row ? 'Ubah Properti' : 'Tambah Properti' ?></h1>
</div>

<form class="ajax-form card max-w-3xl p-6" method="post"
      action="<?= site_url('admin/properties' . ($row ? '/' . $row['id'] : '')) ?>">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label class="label">Kode Properti <span class="text-red-500">*</span></label>
            <input class="input font-mono" type="text" name="code" value="<?= esc($row['code'] ?? '') ?>" placeholder="KOS-A" required>
            <p class="mt-1 text-xs text-slate-400">Kode unik, mis. KOS-A</p>
        </div>
        <div>
            <label class="label">Nama Properti <span class="text-red-500">*</span></label>
            <input class="input" type="text" name="name" value="<?= esc($row['name'] ?? '') ?>" placeholder="Kos Melati" required>
        </div>

        <div class="md:col-span-2">
            <label class="label">Alamat</label>
            <textarea class="input" name="address" rows="2"><?= esc($row['address'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="label">Kota</label>
            <input class="input" type="text" name="city" value="<?= esc($row['city'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Provinsi</label>
            <input class="input" type="text" name="province" value="<?= esc($row['province'] ?? '') ?>">
        </div>

        <div>
            <label class="label">Telepon</label>
            <input class="input" type="text" name="phone" value="<?= esc($row['phone'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Jumlah Lantai</label>
            <input class="input" type="number" name="total_floors" min="1" max="50" value="<?= esc($row['total_floors'] ?? 1) ?>">
        </div>

        <div>
            <label class="label">Tanggal Jatuh Tempo Default</label>
            <input class="input" type="number" name="invoice_due_day" min="1" max="28" value="<?= esc($row['invoice_due_day'] ?? 5) ?>">
        </div>
        <div>
            <label class="label">Jenis Denda Keterlambatan</label>
            <select class="input" name="late_fee_type">
                <?php $lt = $row['late_fee_type'] ?? 'none'; ?>
                <option value="none" <?= $lt === 'none' ? 'selected' : '' ?>>Tanpa denda</option>
                <option value="flat" <?= $lt === 'flat' ? 'selected' : '' ?>>Nominal tetap (Rp)</option>
                <option value="percent" <?= $lt === 'percent' ? 'selected' : '' ?>>Persen (%)</option>
            </select>
        </div>
        <div>
            <label class="label">Nilai Denda</label>
            <input class="input" type="number" name="late_fee_value" min="0" step="0.01" value="<?= esc($row['late_fee_value'] ?? 0) ?>">
        </div>

        <div class="md:col-span-2">
            <label class="label">Rekening Pembayaran</label>
            <textarea class="input" name="bank_info" rows="2" placeholder="Bank BCA 1234567890 a.n. ..."><?= esc($row['bank_info'] ?? '') ?></textarea>
        </div>

        <div class="md:col-span-2">
            <label class="label">Tata Tertib</label>
            <textarea class="input" name="rules" rows="4" placeholder="Aturan yang berlaku bagi penghuni"><?= esc($row['rules'] ?? '') ?></textarea>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-primary-600"
                   <?= ($row['is_active'] ?? 1) ? 'checked' : '' ?>>
            Properti aktif (ditampilkan pada pilihan pengelola)
        </label>
    </div>

    <div class="mt-6 flex justify-end gap-2">
        <a href="<?= site_url('admin/properties') ?>" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">Simpan</button>
    </div>
</form>

<?= $this->endSection() ?>
