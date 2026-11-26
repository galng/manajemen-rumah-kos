<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6">
    <a href="<?= site_url('admin/managers') ?>" class="text-sm font-medium text-primary-600 hover:text-primary-700">← Kembali ke daftar</a>
    <h1 class="mt-2 text-xl font-bold text-slate-800 lg:text-2xl"><?= $row ? 'Ubah Pengelola' : 'Tambah Pengelola' ?></h1>
</div>

<form class="ajax-form card max-w-3xl p-6" method="post"
      action="<?= site_url('admin/managers' . ($row ? '/' . $row['id'] : '')) ?>">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label class="label">Nama Lengkap <span class="text-red-500">*</span></label>
            <input class="input" type="text" name="name" value="<?= esc($row['name'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Email <span class="text-red-500">*</span></label>
            <input class="input" type="email" name="email" value="<?= esc($row['email'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Telepon</label>
            <input class="input" type="text" name="phone" value="<?= esc($row['phone'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Kata Sandi <?= $row ? '(kosongkan bila tidak diganti)' : '<span class="text-red-500">*</span>' ?></label>
            <input class="input" type="password" name="password" <?= $row ? '' : 'required' ?>
                   minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
        </div>

        <div class="md:col-span-2">
            <label class="label">Properti yang Ditugaskan</label>
            <select class="input" name="property_ids[]" multiple size="6">
                <?php foreach ($properties as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $assigned, true) ? 'selected' : '' ?>>
                        <?= esc($p['code'] . ' — ' . $p['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
            <p class="mt-1 text-xs text-slate-400">Tahan Ctrl/Cmd untuk memilih lebih dari satu.</p>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 md:col-span-2">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-primary-600"
                   <?= ($row['is_active'] ?? 1) ? 'checked' : '' ?>>
            Akun aktif (dapat masuk ke aplikasi)
        </label>
    </div>

    <div class="mt-6 flex justify-end gap-2">
        <a href="<?= site_url('admin/managers') ?>" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">Simpan</button>
    </div>
</form>

<?= $this->endSection() ?>
