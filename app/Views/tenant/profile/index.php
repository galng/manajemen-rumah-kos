<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Profil</h1>
        <p class="text-sm text-slate-500">Kelola data pribadi dan kata sandi akun portal Anda.</p>
    </div>
</div>

<div class="max-w-md">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Data Pribadi</h3>
        <form class="ajax-form" method="post" action="/tenant/profile">
            <div class="mb-4">
                <label class="label">Nama Lengkap</label>
                <input class="input" type="text" name="full_name"
                    value="<?= esc($tenant['full_name'] ?? ($user['name'] ?? '')) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="label">Telepon</label>
                <input class="input" type="text" name="phone"
                    value="<?= esc($tenant['phone'] ?? ($user['phone'] ?? '')) ?>">
            </div>
            <div class="mb-4">
                <label class="label">Email</label>
                <input class="input" type="email" name="email"
                    value="<?= esc($tenant['email'] ?? ($user['email'] ?? '')) ?>">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Profil</button>
            </div>
        </form>
    </div>

    <div class="card p-5 mt-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Ubah Kata Sandi</h3>
        <form class="ajax-form" method="post" action="/tenant/profile/password">
            <div class="mb-4">
                <label class="label">Kata Sandi Saat Ini</label>
                <input class="input" type="password" name="current_password" required autofocus>
            </div>
            <div class="mb-4">
                <label class="label">Kata Sandi Baru</label>
                <input class="input" type="password" name="password" minlength="8" required>
            </div>
            <div class="mb-4">
                <label class="label">Konfirmasi Kata Sandi Baru</label>
                <input class="input" type="password" name="password_confirm" minlength="8" required>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Ubah Kata Sandi</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
