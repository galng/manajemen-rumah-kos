<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="max-w-md mx-auto py-8">
    <div class="card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-neutral-800">Kode Pemulihan MFA</h2>
            <a href="/mfa/manage" class="text-sm text-neutral-500 hover:text-neutral-700">Kembali</a>
        </div>

        <?php if (! empty($backupCodes)): ?>
        <!-- Kode pemulihan asli — hanya ditampilkan sekali saat aktivasi -->
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg">
            <p class="text-xs font-semibold text-emerald-700 uppercase mb-3">Kode Pemulihan Anda (tampil sekali)</p>
            <div class="grid grid-cols-2 gap-2 mb-4">
                <?php foreach ($backupCodes as $code): ?>
                    <span class="px-3 py-2 bg-white border border-emerald-100 rounded text-sm font-mono text-neutral-800 select-all"><?= esc($code) ?></span>
                <?php endforeach ?>
            </div>
            <p class="text-xs text-emerald-700">
                Salin dan simpan di tempat aman (password manager). Setiap kode hanya dapat digunakan sekali.
            </p>
        </div>

        <form method="post" action="<?= site_url('mfa/backup-codes') ?>" class="mb-4">
            <?= csrf_field() ?>
            <button type="submit" class="btn-primary w-full">Saya sudah menyimpan kode ini</button>
        </form>
        <?php else: ?>
        <div class="mb-6 p-4 bg-amber-50 border border-amber-100 rounded-lg">
            <p class="text-xs font-semibold text-amber-700 uppercase mb-2">Penting!</p>
            <p class="text-sm text-neutral-700 mb-3">
                Kode pemulihan ditampilkan sekali saat Anda pertama kali mengaktifkan MFA.
                Simpan kode-kode tersebut di tempat aman. Setiap kode hanya dapat digunakan sekali.
            </p>
            <p class="text-sm text-neutral-600">
                Jika Anda kehilangan akses ke aplikasi authenticator, gunakan salah satu kode pemulihan ini untuk masuk.
            </p>
        </div>
        <?php endif ?>

        <div class="mb-6">
            <p class="text-xs font-semibold text-neutral-600 uppercase mb-3">Format kode pemulihan (8 karakter):</p>
            <div class="grid grid-cols-2 gap-2 mb-4">
                <span class="px-3 py-2 bg-neutral-100 rounded text-sm font-mono text-neutral-700">a1b2c3d4</span>
                <span class="px-3 py-2 bg-neutral-100 rounded text-sm font-mono text-neutral-700">e5f6g7h8</span>
            </div>
        </div>

        <div class="alert alert-warning mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-amber-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
            <p class="text-sm text-amber-700 ml-3">
                Jangan pernah membagikan kode pemulihan kepada siapa pun, termasuk admin KosKu.
            </p>
        </div>

        <a href="/mfa/manage" class="btn-secondary w-full">Kembali ke Pengaturan MFA</a>
    </div>
</div>

<?= $this->endSection() ?>
