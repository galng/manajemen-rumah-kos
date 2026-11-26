<form class="ajax-form" method="post" action="<?= site_url('manager/tenants' . (isset($row) && $row ? '/' . $row['id'] : '')) ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="label">Nama Lengkap</label>
            <input class="input" type="text" name="full_name"
                value="<?= esc($row['full_name'] ?? '') ?>" required autofocus>
        </div>
        <div>
            <label class="label">NIK (16 digit)</label>
            <input class="input" type="text" name="nik" maxlength="16"
                value="<?= esc($row['nik'] ?? '') ?>" required>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Jenis Kelamin</label>
            <select class="input" name="gender" required>
                <option value="laki-laki" <?= (!isset($row) || $row['gender'] === 'laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                <option value="perempuan" <?= (isset($row) && $row['gender'] === 'perempuan') ? 'selected' : '' ?>>Perempuan</option>
            </select>
        </div>
        <div>
            <label class="label">Tanggal Lahir</label>
            <input class="input" type="date" name="birth_date"
                value="<?= esc($row['birth_date'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Status</label>
            <select class="input" name="status" required>
                <option value="calon" <?= (!isset($row) || $row['status'] === 'calon') ? 'selected' : '' ?>>Calon</option>
                <option value="aktif" <?= (isset($row) && $row['status'] === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= (isset($row) && $row['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="label">Telepon</label>
            <input class="input" type="text" name="phone"
                value="<?= esc($row['phone'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Email</label>
            <input class="input" type="email" name="email"
                value="<?= esc($row['email'] ?? '') ?>">
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Pekerjaan</label>
            <input class="input" type="text" name="occupation"
                value="<?= esc($row['occupation'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Instansi</label>
            <input class="input" type="text" name="institution"
                value="<?= esc($row['institution'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Foto KTP</label>
            <input class="input" type="file" name="id_card_photo" accept="image/*">
            <p class="text-xs text-slate-500">Maks 2 MB.</p>
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Alamat Asal</label>
        <textarea class="input" name="origin_address" rows="2"><?= esc($row['origin_address'] ?? '') ?></textarea>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Kontak Darurat - Nama</label>
            <input class="input" type="text" name="emergency_name"
                value="<?= esc($row['emergency_name'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Telepon</label>
            <input class="input" type="text" name="emergency_phone"
                value="<?= esc($row['emergency_phone'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Hubungan</label>
            <input class="input" type="text" name="emergency_relation"
                value="<?= esc($row['emergency_relation'] ?? '') ?>">
        </div>
    </div>

    <?php if (! isset($row) || empty($row['user_id'])): ?>
        <div class="border-t border-slate-200 pt-6">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-3">Akun Portal Penghuni</h3>
            <div class="mb-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="create_account" value="1" class="form-checkbox">
                    Buat akun login portal penghuni
                </label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 portal-fields">
                <div>
                    <label class="label">Email Portal</label>
                    <input class="input" type="email" name="portal_email">
                </div>
                <div>
                    <label class="label">Kata Sandi Portal</label>
                    <input class="input" type="password" name="portal_password" minlength="8">
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Penghuni' ?></button>
    </div>
</form>

<script>
document.querySelector('input[name="create_account"]')?.addEventListener('change', function () {
    const show = this.checked;
    document.querySelectorAll('.portal-fields > div').forEach(function (el) {
        el.style.display = show ? '' : 'none';
        el.querySelector('input,select')?.toggleAttribute('required', show);
    });
});
</script>